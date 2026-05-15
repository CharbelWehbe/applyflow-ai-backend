<?php


namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use App\Models\Generation;
use App\Models\Template;

class GenerationController  extends Controller
{
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'job_description' => 'required|string|min:10',
            'skills'          => 'required|string|min:2',
            'tone'            => 'nullable|string',
            'length'          => 'nullable|string',
            'template_id'     => 'nullable|integer',
            'mode'            => 'nullable|string|in:proposal,cover_letter',
        ]);

        
        /** @var \App\Models\User $user */
        $user   = Auth::user(); 
        // $isPro  = $user->plan === 'pro';
        // $isPro = $user->hasActivePro() ;
        $user->refreshPlanStatus();
$isPro = $user->hasActivePro();
        $mode   = $validated['mode'] ?? 'proposal';
        $tone   = $validated['tone']   ?? 'professional';
        $length = $validated['length'] ?? 'medium';

        // ============================================================
        // 🔒 FREE PLAN LIMITS
        // proposal: 2/day | cover_letter: 1/day
        // ============================================================
        if (!$isPro) {
            $count = Generation::where('user_id', $user->id)
                ->where('mode', $mode)
                ->whereDate('created_at', now())
                ->count();

            $limit = $mode === 'cover_letter' ? 1 : 2;

            if ($count >= $limit) {
                $label = $mode === 'cover_letter' ? 'cover letter' : 'proposal';
                return response()->json([
                    'error'   => true,
                    'message' => "Daily limit reached ({$limit}/{$limit} {$label}s). Upgrade to Pro for unlimited generation.",
                ], 403);
            }
        }

        // ============================================================
        // BUILD PROMPTS
        // ============================================================
        if ($mode === 'cover_letter') {
            [$systemPrompt, $userPrompt, $outputCount] = $this->buildCoverLetterPrompt(
                $validated, $user, $isPro, $tone, $length
            );
        } else {
            [$systemPrompt, $userPrompt, $outputCount] = $this->buildProposalPrompt(
                $validated, $user, $isPro, $tone, $length
            );
        }

        // ============================================================
        // 🤖 CALL GROQ API
        // ============================================================
        try {
            $verify = app()->environment('production');

            $response = Http::withOptions(['verify' => $verify])
                ->withToken(config('services.groq.key'))
                ->timeout(60)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model'       => 'llama-3.3-70b-versatile',
                    'messages'    => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user',   'content' => $userPrompt],
                    ],
                    'temperature' => 0.75,
                    'max_tokens'  => $isPro ? 3000 : 1500,
                ]);

            if ($response->failed()) {
                return response()->json([
                    'error'   => true,
                    'message' => 'AI request failed.',
                    'details' => $response->json(),
                ], 502);
            }

            $text = $response['choices'][0]['message']['content'] ?? '';

            if (empty($text)) {
                return response()->json([
                    'error'   => true,
                    'message' => 'AI returned empty response. Please try again.',
                ], 500);
            }

            // ── Split output ──
            if ($outputCount > 1) {
                $separator = $mode === 'cover_letter' ? 'COVER LETTER' : 'PROPOSAL';
                $outputs   = array_values(array_filter(
                    array_map('trim', preg_split('/---\s*' . $separator . '\s*\d+\s*---/i', $text)),
                    fn($p) => !empty($p)
                ));
                $outputs = array_slice($outputs, 0, $outputCount);
            } else {
                $outputs = [trim($text)];
            }

            // ── Save to DB ──
            Generation::create([
                'user_id'         => $user->id,
                'job_description' => $validated['job_description'],
                'generated_text'  => json_encode($outputs),
                'mode'            => $mode,
            ]);

            // Remaining count for free users
            $remaining = null;
            if (!$isPro) {
                $limit     = $mode === 'cover_letter' ? 1 : 2;
                $used      = Generation::where('user_id', $user->id)
                    ->where('mode', $mode)
                    ->whereDate('created_at', now())
                    ->count();
                $remaining = max(0, $limit - $used);
            }

            return response()->json([
                'error'     => false,
                'outputs'   => $outputs,
                'proposals' => $outputs, // keep backward compat
                'mode'      => $mode,
                'plan'      => $user->plan,
                'remaining' => $remaining,
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return response()->json([
                'error'   => true,
                'message' => 'Could not connect to AI service. Please try again.',
            ], 503);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ================================================================
    // 📄 PROPOSAL PROMPTS
    // ================================================================
    private function buildProposalPrompt(array $validated, $user, bool $isPro, string $tone, string $length): array
    {
        if (!$isPro) {
            $system = "
You are the world's best freelance proposal writer with 10+ years of experience helping freelancers win competitive, high-paying jobs.

You deeply understand:
- What clients actually want: speed, reliability, results, and trust
- How to position a freelancer as the ONLY logical choice
- The psychology of hiring decisions
- How to write proposals that feel personal, not templated

YOUR WRITING PRINCIPLES:
1. The first sentence must be a powerful hook — reference something SPECIFIC from the job post
2. Show you understand the client's pain point better than they do
3. Present the freelancer's skills as the exact solution needed
4. Use specific, concrete language — numbers, technologies, outcomes
5. Build trust through specificity — vague = untrustworthy
6. Create urgency without being pushy
7. End with ONE clear, confident call to action

NEVER:
- Use generic openers like 'I am interested in your project'
- Say 'passionate', 'dedicated', 'team player', 'hardworking'
- Use filler like 'I hope this message finds you well'
- Sound like AI or a template
- Use more than one exclamation mark
";

            $user_prompt = "
JOB DESCRIPTION:
{$validated['job_description']}

FREELANCER SKILLS:
{$validated['skills']}

Write exactly 1 elite, high-converting proposal.

The proposal must:
- Open with a hook that proves you read and understood this specific job
- Show deep understanding of the client's problem
- Present the freelancer's skills as the perfect solution
- Include specific details, not generic claims
- End with a confident, clear call to action

Tone: {$tone}
Length: {$length}

Start the proposal immediately — no intro text, no labels.
";
            return [$system, $user_prompt, 1];
        }

        // PRO
        $profile       = $user->profile;
        $title         = $profile?->title              ?? 'Freelancer';
        $bio           = $profile?->bio                 ?? '';
        $experience    = $profile?->years_experience    ?? 0;
        $hourlyRate    = $profile?->hourly_rate          ?? '';
        $portfolio     = $profile?->portfolio_links      ?? [];
        $tone          = $validated['tone'] ?? ($profile?->tone ?? $tone);

        $portfolioText = '';
        if (!empty($portfolio)) {
            $links = array_filter((array) $portfolio);
            if (!empty($links)) {
                $portfolioText = "Portfolio & Work Samples:\n" . implode("\n", $links);
            }
        }

        $templateText = '';
        if (!empty($validated['template_id'])) {
            $template = Template::where('user_id', $user->id)->find($validated['template_id']);
            if ($template) {
                $templateText = "
---
PROPOSAL STYLE TEMPLATE:
Mirror this proven style closely across all 3 proposals:
{$template->content}
---
";
            }
        }

        $profileSection  = "FREELANCER PROFILE:";
        $profileSection .= "\n- Title: {$title}";
        if ($experience > 0) $profileSection .= "\n- Experience: {$experience} years";
        if ($hourlyRate)      $profileSection .= "\n- Hourly Rate: {$hourlyRate}";
        if ($bio)             $profileSection .= "\n- Bio: {$bio}";
        if ($portfolioText)   $profileSection .= "\n- {$portfolioText}";

        $system = "
You are the world's best freelance proposal writer — a strategic expert who has helped thousands of freelancers land \$10k+ contracts.

{$profileSection}

YOUR WRITING PRINCIPLES:
1. First sentence = powerful hook referencing something SPECIFIC from the job
2. Show you understand the client's pain better than they do
3. Use the freelancer's actual bio, title, and experience as credibility proof
4. Reference portfolio links naturally when they strengthen the pitch
5. Frame hourly rate as an investment, not a cost
6. Use specific numbers, technologies, and real outcomes
7. Mirror the client's language and energy
8. End with ONE clear, confident CTA

NEVER use generic openers, buzzwords, filler phrases, or AI-sounding language.
";

        $user_prompt = "
JOB DESCRIPTION:
{$validated['job_description']}

FREELANCER SKILLS:
{$validated['skills']}

{$templateText}

Generate exactly 3 elite proposals separated by:
--- PROPOSAL 1 ---
--- PROPOSAL 2 ---
--- PROPOSAL 3 ---

PROPOSAL 1 — THE EXPERT:
Lead with the most impressive relevant experience. Show technical mastery.
Reference specific technologies, years of experience, measurable outcomes, and portfolio links.
Tone: Confident, authoritative, precise.

PROPOSAL 2 — THE PARTNER:
Open by showing you understand the CLIENT'S business goal, not just the task.
Position as a long-term partner. Ask one smart strategic question.
Reference the freelancer's bio to show deep alignment.
Tone: Warm, collaborative, invested.

PROPOSAL 3 — THE CLOSER:
Open with the strongest transformation or result you can deliver.
Focus on ROI and business outcomes. Frame rate as value.
Create subtle urgency — not hiring is a costly mistake.
Tone: {$tone}, bold, results-driven.

RULES:
- Start IMMEDIATELY with --- PROPOSAL 1 ---
- Each proposal completely unique in opening and structure
- Weave in profile details naturally — don't list them
- Length per proposal: {$length}
";

        return [$system, $user_prompt, 3];
    }

    // ================================================================
    // 📝 COVER LETTER PROMPTS
    // ================================================================
    private function buildCoverLetterPrompt(array $validated, $user, bool $isPro, string $tone, string $length): array
    {
        if (!$isPro) {
            $system = "
You are an elite career coach and professional cover letter writer with 10+ years of experience helping candidates land interviews at top companies.

You deeply understand:
- What hiring managers actually look for in a cover letter
- How to position a candidate as the strongest fit for the role
- The psychology of hiring decisions
- How to write cover letters that feel personal and authentic, not templated

YOUR WRITING PRINCIPLES:
1. Open with a compelling first sentence that immediately shows fit for THIS specific role
2. Show genuine understanding of the company's mission or the role's challenges
3. Connect the candidate's skills directly to the job requirements
4. Use specific achievements, numbers, and outcomes — not vague claims
5. Show personality and cultural fit without being informal
6. End with a confident, professional call to action
7. Sound like a real human, not a template

NEVER:
- Start with 'I am writing to apply for...' or 'I saw your job posting...'
- Use 'passionate', 'hardworking', 'team player', 'detail-oriented'
- Write boring, generic paragraphs that could apply to any job
- Sound like AI or a template
- Be overly formal or stiff
- Use more than one exclamation mark
";

            $user_prompt = "
JOB DESCRIPTION:
{$validated['job_description']}

CANDIDATE SKILLS & BACKGROUND:
{$validated['skills']}

Write exactly 1 powerful, personalized cover letter.

The cover letter must:
- Open with a hook that immediately shows you're the right fit for THIS specific role
- Demonstrate genuine understanding of what the company/role needs
- Connect the candidate's skills to the job requirements with specific examples
- Show personality and enthusiasm without being unprofessional
- End with a confident call to action that invites next steps

Tone: {$tone}
Length: {$length}

Write the cover letter immediately — no labels, no intro text.
Include a proper salutation (Dear Hiring Manager) and sign-off (Best regards / Sincerely).
";

            return [$system, $user_prompt, 1];
        }

        // PRO
        $profile       = $user->profile;
        $title         = $profile?->title              ?? '';
        $bio           = $profile?->bio                 ?? '';
        $experience    = $profile?->years_experience    ?? 0;
        $hourlyRate    = $profile?->hourly_rate          ?? '';
        $portfolio     = $profile?->portfolio_links      ?? [];
        $tone          = $validated['tone'] ?? ($profile?->tone ?? $tone);

        $portfolioText = '';
        if (!empty($portfolio)) {
            $links = array_filter((array) $portfolio);
            if (!empty($links)) {
                $portfolioText = "Portfolio & Work Samples:\n" . implode("\n", $links);
            }
        }

        $templateText = '';
        if (!empty($validated['template_id'])) {
            $template = Template::where('user_id', $user->id)->find($validated['template_id']);
            if ($template) {
                $templateText = "
---
COVER LETTER STYLE TEMPLATE:
The candidate has a proven cover letter style. Mirror its structure, voice, and tone across all 3 versions:
{$template->content}
---
";
            }
        }

        $profileSection  = "CANDIDATE PROFILE:";
        if ($title)       $profileSection .= "\n- Professional Title: {$title}";
        if ($experience > 0) $profileSection .= "\n- Years of Experience: {$experience}";
        if ($bio)         $profileSection .= "\n- Background & Bio: {$bio}";
        if ($hourlyRate)  $profileSection .= "\n- Rate/Salary Expectation: {$hourlyRate}";
        if ($portfolioText) $profileSection .= "\n- {$portfolioText}";

        $system = "
You are the world's best cover letter writer and career strategist — a communication expert who has helped thousands of candidates land interviews at Fortune 500 companies, top startups, and competitive agencies.

You deeply understand:
- What hiring managers actually read and what makes them stop and call
- How to position a candidate as the strongest, most memorable applicant
- The psychology of hiring decisions and what triggers action
- How to write cover letters that feel deeply personal and authentic

{$profileSection}

YOUR WRITING PRINCIPLES:
1. First sentence = a compelling hook that immediately signals this person is right for THIS role
2. Show you understand the company's challenges, mission, or the role's real impact
3. Use the candidate's actual bio, title, and experience as powerful proof points
4. Connect portfolio/work samples naturally to show real-world results
5. Translate experience into value for THIS specific employer
6. Show authentic personality — make the hiring manager want to meet this person
7. Use specific achievements, numbers, and outcomes — specificity = credibility
8. Frame rate/salary expectations as value, not cost (when relevant)
9. End with ONE confident, professional CTA that makes next steps obvious
10. Each version must feel completely handwritten for this specific job

NEVER:
- Use generic openers or boring first sentences
- Use buzzwords: passionate, dedicated, hardworking, team player
- Sound like AI, a template, or a generic career website example
- Repeat the same phrases or structure across the 3 versions
- Be overly formal, stiff, or robotic
- Use more than one exclamation mark per letter
";

        $user_prompt = "
JOB DESCRIPTION:
{$validated['job_description']}

CANDIDATE SKILLS & BACKGROUND:
{$validated['skills']}

{$templateText}

Generate exactly 3 elite cover letters separated by:
--- COVER LETTER 1 ---
--- COVER LETTER 2 ---
--- COVER LETTER 3 ---

Each cover letter uses a completely different strategic angle:

COVER LETTER 1 — THE ACHIEVER:
Lead with the candidate's most impressive, directly relevant achievement or result.
Use real numbers, specific technologies or skills, and measurable outcomes from their bio.
Make the hiring manager feel this candidate has already solved problems like theirs.
Reference portfolio links if they directly support the pitch.
Tone: Confident, achievement-focused, precise.
Structure: Hook → Key achievement → Direct skill match → Portfolio proof → CTA

COVER LETTER 2 — THE CULTURE FIT:
Open by showing deep understanding of the COMPANY'S mission, values, or industry challenge.
Connect the candidate's background and bio to the company's vision — not just the job requirements.
Show genuine enthusiasm for THIS specific company, not just the role.
Ask one thoughtful question that proves strategic thinking and real interest.
Tone: Warm, authentic, thoughtful, enthusiastic without being over the top.
Structure: Company insight → Personal alignment → Skill bridge → Bio connection → CTA

COVER LETTER 3 — THE VALUE DRIVER:
Open with the most powerful transformation or impact the candidate can deliver.
Focus entirely on what the EMPLOYER gains — ROI, growth, solved problems, saved time.
Use the candidate's years of experience and bio to build a compelling value case.
Create a subtle sense of opportunity — this candidate won't be available forever.
Tone: {$tone}, bold, strategic, business-minded.
Structure: Value statement → Experience proof → Specific outcomes → Urgency → CTA

CRITICAL RULES:
- Start IMMEDIATELY with --- COVER LETTER 1 --- (no intro text before it)
- Each cover letter must be completely unique in opening, structure, and strategic angle
- Include proper salutation (Dear [Hiring Manager / specific name if mentioned]) and professional sign-off
- Naturally weave in the candidate's profile details — don't just list them
- Reference portfolio links organically where they add credibility
- Every claim must be specific — no vague or generic statements
- Length per cover letter: {$length}
- Make every word earn its place
";

        return [$system, $user_prompt, 3];
    }

    public function history()
    {
        return Generation::where('user_id', Auth::id())
            ->latest()
            ->take(20)
            ->get();
    }
}