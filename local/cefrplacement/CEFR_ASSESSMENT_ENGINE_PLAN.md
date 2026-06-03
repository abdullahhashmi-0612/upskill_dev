# CEFR Assessment Engine Plan

## Summary

The current CEFR workflow depends on manually changing quiz IDs in two different plugin settings:

- `local_cefrspeakingeval` for AI evaluation.
- `local_cefrplacement` for reporting.

This creates friction whenever a new CEFR quiz is created. The long-term solution is to move away from global quiz ID settings and introduce a CEFR assessment registry. A quiz should be enabled once as a CEFR assessment, then AI evaluation and reporting should work automatically from that registry.

The work should be split into two phases.

## Phase 1: Unified CEFR Assessment Registry

### Goal

Create one control layer for CEFR-enabled quizzes so admins no longer need to enter quiz IDs in multiple settings pages.

### Scope

Phase 1 keeps the current scoring behavior:

- Non-RecordRTC questions count as Listening.
- RecordRTC questions count as Speaking.
- AI evaluation continues to grade RecordRTC speaking questions.
- Reports continue to show Listening, Speaking, Total, CEFR, status, and diagnostic comments.

The main change is operational: a quiz is enabled once and then both evaluation and reporting use that shared configuration.

### Recommended Plugin Direction

Use `local_cefrplacement` as the main CEFR control and reporting plugin.

The current `local_cefrspeakingeval` functionality can either be:

- merged into `local_cefrplacement`, or
- kept as a service layer but made dependent on the shared CEFR assessment registry.

The cleaner long-term direction is one CEFR plugin that owns:

- quiz enablement,
- evaluation orchestration,
- report views,
- exports,
- diagnostics,
- shared settings.

### CEFR Assessment Registry

Add a table such as:

```text
local_cefrplacement_assessment
```

Suggested fields:

```text
id
courseid
quizid
cmid
name
enabled
autograde
reportenabled
sectionmaxlistening
sectionmaxspeaking
timecreated
timemodified
createdby
modifiedby
```

Default section max values:

```text
Listening: 25
Speaking: 25
```

### Admin UI

Add a page:

```text
Site administration > CEFR Placement > Manage assessments
```

The page should allow admins to:

- select a course,
- select a quiz from that course,
- enable or disable CEFR assessment,
- enable or disable AI autograding,
- enable or disable reporting,
- set Listening max score,
- set Speaking max score.

The UI should avoid manual quiz ID entry wherever possible.

### Evaluation Flow

Current behavior:

```text
quiz attempt submitted
-> check one configured quiz ID
-> evaluate RecordRTC questions
```

New Phase 1 behavior:

```text
quiz attempt submitted
-> check if quiz exists in CEFR assessment registry and is enabled
-> if autograde is enabled, queue an adhoc evaluation task
-> evaluate RecordRTC questions
-> write manual grades back to Moodle question attempts
-> recompute quiz final grade
```

### Report Flow

Current behavior:

```text
/local/cefrplacement/index.php
-> report for one configured quiz
```

New Phase 1 behavior:

```text
/local/cefrplacement/index.php
-> list or dropdown of enabled CEFR assessments
-> selected assessment report
```

Example URLs:

```text
/local/cefrplacement/index.php?assessmentid=3
/local/cefrplacement/user.php?id=1807&assessmentid=3
```

Exports should also include the selected assessment ID.

### Backward Compatibility

During upgrade:

1. Read old `local_cefrplacement/placementquizid`.
2. Read old `local_cefrspeakingeval/speakingquizid`.
3. Resolve either quiz ID or activity ID to the Moodle quiz.
4. Create an assessment registry row if one does not already exist.
5. Keep old settings temporarily but mark them as deprecated or hide them from the main workflow.

### Phase 1 Acceptance Criteria

- Admin can enable multiple CEFR quizzes without editing global quiz ID settings.
- AI evaluator only runs for CEFR-enabled quizzes.
- Report page can show results for any enabled CEFR quiz.
- User breakdown page works per selected assessment.
- Existing report exports still work.
- Existing single mixed quiz behavior remains unchanged.
- Existing configured quiz IDs are migrated into the registry.

## Phase 2: Full CEFR Evaluation Engine

### Goal

Upgrade the system from speaking-only AI evaluation to a full quiz-level CEFR evaluation engine.

The engine should evaluate every CEFR-mapped quiz question that requires AI judgment, while allowing Moodle to keep grading objective question types such as MCQ.

Phase 2 should use the descriptor model from `local_cefrspeakingeval/Final Test.docx` as the primary source. The IELTS Speaking Band Descriptors should be used only as a supporting reference for speaking-quality principles such as fluency, lexical control, grammar accuracy, pronunciation, coherence, and intelligibility.

### Core Assessment Model From Final Test.docx

The CEFR assessment model is workplace-focused and reports from A2 to C2.

Recommended test shape:

```text
Listening section: 10 questions, 5 marks each, 50 raw marks scaled to 25.
Speaking section: 10 prompts, 5 marks each, 50 raw marks scaled to 25.
Final score: Listening /25 + Speaking /25 = Total /50.
```

Recommended randomized band distribution per candidate:

```text
2 A2 + 2 B1 + 2 B2 + 2 C1 + 2 C2 listening items
2 A2 + 2 B1 + 2 B2 + 2 C1 + 2 C2 speaking prompts
```

Question pool target from the document:

```text
Listening: 33 items = 5 A2, 7 B1, 7 B2, 7 C1, 7 C2
Speaking: 33 prompts = 5 A2, 7 B1, 7 B2, 7 C1, 7 C2
```

Final CEFR reporting bands:

```text
0-10   = Below A2 / Foundation Support Needed
11-20  = A2
21-30  = B1
31-40  = B2
41-45  = C1
46-50  = C2
```

Split-profile rule:

```text
If Listening and Speaking scaled scores differ by more than 8 marks, report a split profile.
Example: B2 overall, listening development required.
```

### Important Naming Decision

Use the word `descriptors`, not `rubrics`, for Phase 2 wording, UI labels, settings, database names, and AI prompts wherever practical.

Old wording to avoid in new work:

```text
rubric
rubric criteria
rubric score
```

Preferred wording:

```text
descriptor
evaluation descriptor
descriptor score
criterion score
```

### Question Types To Evaluate

Phase 2 should evaluate the whole CEFR-enabled quiz, but not every question requires AI.

AI should evaluate:

- RecordRTC speaking responses.
- RecordRTC listening-comprehension responses.
- Short-answer listening responses where semantic meaning matters.
- Long-answer / essay / open-text responses.
- Any future open-response question type explicitly mapped for AI scoring.

AI should not evaluate:

- Single-answer MCQ questions that Moodle can grade objectively.

Moodle or rule-based logic should normally handle:

- MCQ answer-key scoring.
- Multi-choice / multi-select objective scoring, unless custom CEFR partial-credit logic is required.

### Critical Change From Phase 1

RecordRTC must no longer automatically mean Speaking.

Every question in a CEFR-enabled quiz needs a question map that explicitly defines:

```text
section: listening | speaking
skilltype: mcq | multiselect | shortanswer | longanswer | recordrtc_listening | recordrtc_speaking
cefrband: A2 | B1 | B2 | C1 | C2
item_id: source item identifier such as L-B2-03 or S-C1-05
```

Examples:

```text
RecordRTC + section=speaking + skilltype=recordrtc_speaking
RecordRTC + section=listening + skilltype=recordrtc_listening
Short answer + section=listening + skilltype=shortanswer
Essay + section=listening + skilltype=longanswer
MCQ + section=listening + skilltype=mcq
```

### Listening Descriptors

Listening scoring should follow the item type rules in `Final Test.docx`.

#### MCQ

Moodle should grade MCQ using the answer key.

CEFR engine behavior:

```text
Read Moodle question attempt grade.
Classify the score under Listening.
Do not call AI for MCQ.
```

Scoring rule:

```text
5 = correct option
0 = any other option, blank, or invalid answer
```

#### Multi-choice / Multi-select

Use Moodle scoring where the question is already configured correctly. If custom CEFR scoring is needed, use the document rule:

```text
5 = all correct options and no wrong options
3 = two correct and no wrong option
2 = one correct and no wrong option
0 = any wrong option, too many options, blank, or invalid answer
```

#### Short Answer

AI should evaluate semantic equivalence, not exact wording.

Scoring rule:

```text
5 = full semantic match
4 = correct meaning with minor missing detail
3 = partially correct central idea
2 = limited relevant detail
1 = vague but related answer
0 = wrong, irrelevant, blank, or copied question text
```

#### Long Answer / Open Text

AI should evaluate meaning against the expected answer or content markers.

The score should focus on listening comprehension first, not writing style, unless the descriptor specifically requires professional written response quality.

Suggested scoring logic:

```text
5 = complete and accurate meaning with all required details
4 = mostly accurate with minor omission
3 = central meaning understood but incomplete
2 = limited relevant understanding
1 = very vague or weakly related
0 = wrong, irrelevant, blank, copied prompt, or no demonstrated comprehension
```

#### RecordRTC Listening

Some listening questions may require the learner to respond by voice. These must be evaluated as Listening, not Speaking.

Flow:

```text
audio prompt/question
-> learner records spoken response
-> STT transcribes learner response
-> AI evaluates comprehension against expected answer/content markers
-> score counts under Listening
```

Pronunciation should not dominate RecordRTC listening scores. If the answer is understandable enough to judge meaning, score comprehension. If audio quality or intelligibility prevents reliable scoring, flag for review.

#### CEFR Listening Capability Signals

Use these descriptors to guide listening evaluation by level:

```text
A2: Understands short, clear workplace announcements, simple instructions, dates, times, locations, and direct requests.
B1: Follows main points and multiple action items in familiar workplace situations; identifies simple reasons and complaints.
B2: Understands implied concerns, conditions, priorities, tone, and practical consequences in professional conversations.
C1: Interprets nuanced stakeholder meaning, accountability, reputational risk, evidence, ambiguity, and advanced professional vocabulary.
C2: Understands subtle distinctions, strategic implications, concessions, reframing, and communication risk under pressure.
```

### Speaking Descriptors

Speaking should be scored out of 5 per prompt using five 1-mark descriptors from `Final Test.docx`.

If Moodle and the evaluator support decimals, each descriptor can receive:

```text
0, 0.5, or 1
```

The prompt total is the sum of the five descriptor scores.

#### 1. Pronunciation And Intelligibility

```text
1   = Understandable with little effort. Key words are clear. Stress, rhythm, and intonation support meaning. Accent is not penalized unless it affects understanding.
0.5 = Generally understandable, but some words or phrases require effort. Occasional unclear sounds, stress, or rhythm issues.
0   = Frequent unintelligibility, missing key words, or pronunciation prevents reliable understanding.
```

#### 2. Fluency And Coherence

```text
1   = Speech flows naturally enough for the task. Pauses do not interrupt meaning. Ideas are logically connected.
0.5 = Some long pauses, restarts, or repetitions, but the message is mostly recoverable.
0   = Very broken delivery, excessive pauses, fragmented ideas, or response too short to assess.
```

#### 3. Grammar Range And Accuracy

```text
1   = Grammar is controlled for the level. Sentence structures support meaning. Errors are rare or non-disruptive.
0.5 = Frequent errors, but meaning is mostly clear. Limited control of complex forms.
0   = Errors or fragments often obscure meaning; little evidence of sentence control.
```

#### 4. Vocabulary Range And Precision

```text
1   = Uses appropriate workplace vocabulary with enough variety and precision. Can paraphrase when needed.
0.5 = Vocabulary is adequate but repetitive, basic, or occasionally inaccurate.
0   = Vocabulary is too limited, vague, or inappropriate to complete the task.
```

#### 5. Task Fulfillment And Professional Tone

```text
1   = Addresses all required parts, uses an appropriate professional tone, and gives a clear/actionable response.
0.5 = Partially addresses the prompt or misses one important element. Tone is acceptable but could be clearer or more professional.
0   = Off-topic, incomplete, unprofessional, memorized without relevance, or fails to answer the prompt.
```

Important IELTS-informed principles:

- Do not penalize accent unless it affects intelligibility.
- Do not give a high score for speech that is fluent but off-topic.
- Do not give a high score for memorized language that does not answer the prompt.
- Higher-level scores require clear evidence of coherence, lexical control, grammar control, and intelligibility.
- For C1/C2 prompts, reward strategic clarity, nuance, diplomacy, evidence, controlled tone, and ability to handle ambiguity.

#### Fixed-Text Speaking Exception

For Read Aloud and Repeat Sentence prompts, the AI should not score creative vocabulary or original grammar.

Use five adapted descriptors instead:

```text
pronunciation
fluency
word/text accuracy
structure retention
completion/meaning preservation
```

### Speaking CEFR Capability Signals

Use these descriptors to guide speaking evaluation by level:

```text
A2: Can produce simple workplace sentences and short responses. Speech may be slow, but routine meaning is understandable.
B1: Can explain familiar workplace situations, ask for clarification, and respond politely. Errors occur but communication generally succeeds.
B2: Can organize updates, explain reasons and impact, compare options, and handle routine client/stakeholder concerns professionally.
C1: Can summarize complex situations, negotiate, defend recommendations, manage tone, and communicate with fluency and nuance.
C2: Can respond strategically and precisely in ambiguity, crisis, or executive-level conversations with strong control of tone and meaning.
```

### Question-Level CEFR Mapping

Add a table such as:

```text
local_cefrplacement_question_map
```

Suggested fields:

```text
id
assessmentid
quizid
slot
questionid
section
skilltype
itemid
cefrband
descriptorid
expectedanswerjson
contentmarkersjson
maxscore
enabled
timecreated
timemodified
```

Notes:

- `itemid` stores source IDs such as `L-C2-04` or `S-B2-05`.
- `expectedanswerjson` stores answer keys or expected semantic meaning for listening items.
- `contentmarkersjson` stores required prompt markers for speaking and open-response scoring.
- `section` controls report grouping.
- `skilltype` controls evaluation mode.

### Descriptor Registry

Add a table such as:

```text
local_cefrplacement_descriptors
```

Suggested fields:

```text
id
name
section
skilltype
cefrband
criteriajson
scoringrulesjson
prompttemplate
enabled
timecreated
timemodified
```

Descriptor records should support:

- Listening MCQ rule descriptors.
- Listening multi-select rule descriptors.
- Listening short-answer semantic descriptors.
- Listening long-answer/open-response descriptors.
- RecordRTC listening comprehension descriptors.
- RecordRTC speaking descriptors.
- Fixed-text speaking descriptors for Read Aloud and Repeat Sentence.

### AI Evaluation Output Contract

The AI evaluator should return structured JSON similar to the template in `Final Test.docx`.

Suggested output:

```json
{
  "candidate_id": "...",
  "item_id": "S-B2-05",
  "section": "listening|speaking",
  "skilltype": "recordrtc_speaking",
  "raw_score": 0,
  "max_score": 5,
  "criterion_scores": {
    "pronunciation_intelligibility": 0,
    "fluency_coherence": 0,
    "grammar_range_accuracy": 0,
    "vocabulary_range_precision": 0,
    "task_fulfillment_tone": 0
  },
  "listening_semantic_match": "full|partial|weak|none|not_applicable",
  "transcript": "...",
  "brief_rationale": "...",
  "confidence": "high|medium|low",
  "flags": ["audio_quality", "off_topic", "too_short", "borderline", "manual_review"]
}
```

Important scoring rules:

- Blank, silent, or unrelated responses must score 0 or be flagged for technical review.
- If the candidate answers the wrong question, Task Fulfillment must be 0.
- Do not award high Task Fulfillment unless required content markers are addressed.
- Score only the evidence present in the response.
- Do not invent missing content.
- Keep feedback factual and professional.

### Full Quiz Evaluation Flow

New Phase 2 flow:

```text
quiz attempt submitted
-> check CEFR assessment registry
-> load quiz attempt
-> load question map for assessment
-> iterate mapped questions
-> skip AI for objective MCQ questions and read Moodle grade
-> apply rule-based scoring for configured multi-select items if needed
-> transcribe audio for RecordRTC items
-> evaluate AI-required text/audio answers using descriptors
-> store CEFR evaluation records
-> write grades back to Moodle question attempts where AI/manual grading is needed
-> recompute quiz grade
-> build Listening and Speaking scaled scores
-> generate descriptor-based diagnostic comments
-> show report
```

### Evaluation Record Storage

The existing speaking evaluation table should be generalized or replaced with a broader table such as:

```text
local_cefrplacement_eval
```

Suggested fields:

```text
id
assessmentid
quizid
attemptid
userid
slot
questionattemptid
questionid
section
skilltype
itemid
cefrband
descriptorid
inputtext
transcript
rawresponsejson
criteriajson
score
maxscore
normalizedmark
feedbackjson
confidence
flagsjson
status
errormessage
timecreated
timemodified
```

Statuses:

```text
pending
processing
transcribed
evaluated
graded
failed
skipped
manual_review
```

### Quality And Moderation Rules

Use the moderation guidance from `Final Test.docx`:

```text
No audio or silent recording -> do not score; flag technical failure.
Transcript confidence below threshold -> flag for human review.
Response too short -> score only what is present and flag.
Off-topic or memorized response -> Task Fulfillment must be 0; flag for review.
Borderline CEFR result -> label borderline and include in pilot moderation sample.
Large section imbalance -> report split profile.
High-stakes C1/C2 placement -> recommend human moderation sample.
```

### Report Changes

The report should no longer split sections by question type alone.

Current Phase 1 logic:

```text
non-RecordRTC = Listening
RecordRTC = Speaking
```

Phase 2 logic:

```text
question_map.section = Listening or Speaking
```

Report should show:

- quiz name,
- course name,
- learner,
- Listening scaled score out of 25,
- Speaking scaled score out of 25,
- total score out of 50,
- CEFR level,
- split-profile warning where applicable,
- AI diagnostic comment,
- strengths,
- development areas,
- role readiness indicator,
- AI confidence flag,
- question-level breakdown,
- descriptor-level feedback,
- transcript or text response where applicable.

Suggested role readiness labels:

```text
Internal communication support
Routine client-ready
Advanced client-ready
Leadership/escalation-ready
```

### Admin UI For Question Mapping

For each CEFR-enabled quiz, add a mapping page:

```text
Manage assessments > Configure questions
```

This page should list quiz slots and questions.

Admin can set:

- section: Listening or Speaking,
- skill type,
- CEFR band,
- item ID,
- descriptor,
- expected answer / answer key,
- content markers,
- max score,
- enabled/disabled.

Useful defaults:

```text
multichoice single-answer -> Listening / MCQ
multichoice multiple-answer -> Listening / Multi-select
shortanswer -> Listening / Short answer
essay -> Listening / Long answer or open response
recordrtc -> Speaking / RecordRTC speaking
```

Admins must be able to override RecordRTC to:

```text
Listening / RecordRTC listening
```

### Backfill Existing Attempts

Add an action:

```text
Evaluate existing attempts
```

This should queue adhoc tasks for submitted attempts that do not already have completed CEFR evaluation records.

The task must be idempotent by:

```text
assessmentid + attemptid + slot
```

### Phase 2 Acceptance Criteria

- CEFR-enabled quiz can contain mixed question types.
- MCQ questions are not sent to AI and are included from Moodle grades.
- Multi-select questions can use Moodle scoring or CEFR custom partial-credit rules.
- Short-answer responses can be AI evaluated for semantic meaning.
- Long-answer/open-text responses can be AI evaluated where mapped.
- RecordRTC can be mapped as Listening or Speaking.
- Speaking uses the five descriptors from `Final Test.docx`.
- Fixed-text speaking prompts use the adapted fixed-text descriptor set.
- Listening evaluation uses item type rules and CEFR listening capability signals from `Final Test.docx`.
- Descriptor records can be changed without code changes.
- Reports use the question map rather than assuming by question type.
- Reports show descriptor-level feedback, strengths, development areas, confidence flags, and split-profile warnings.
- Existing reports still export to Excel and PDF.
- Re-running evaluation is idempotent for the same assessment, attempt, and slot.
- Borderline, poor-audio, too-short, off-topic, and low-confidence responses are flagged for review.

## Phase 3: AI Learning Roadmap Engine

### Goal

Add an AI-generated learner roadmap after the CEFR assessment result is available.

Phase 3 should not change the Phase 2 evaluation logic. It should consume the final CEFR result, section scores, descriptor-level feedback, strengths, development areas, and confidence flags to generate a practical learning path for the candidate.

### Future Scope

The roadmap should recommend what the candidate should do next based on:

- overall CEFR level,
- Listening score,
- Speaking score,
- split-profile warning,
- descriptor-level weaknesses,
- descriptor-level strengths,
- role readiness indicator,
- available LMS courses,
- additional roadmap content and learning material provided later.

### LMS Course Matching

The system should first look for relevant existing courses already available in the LMS.

Future course matching should consider:

- course category,
- course name,
- course summary/description,
- course tags if available,
- target CEFR level if stored,
- skill focus such as listening, pronunciation, fluency, grammar, vocabulary, professional tone, client communication, escalation handling, or leadership communication,
- enrollment availability,
- course completion status for the candidate.

The category structure, course grouping rules, and any additional metadata requirements will be provided later.

### Additional Roadmap Content

In addition to LMS courses, the roadmap engine should support extra content provided by the admin or L&D team.

Future content may include:

- recommended practice activities,
- internal learning resources,
- external links,
- PDF/Doc material,
- department-specific communication tracks,
- role-specific speaking practice,
- manager coaching suggestions,
- timelines such as 2-week, 4-week, or 8-week development plans.

The exact categories and content structure will be provided later.

### Roadmap Output

The candidate roadmap should be clear, supportive, and action-oriented.

Suggested output fields:

```text
current_cefr_level
listening_development_priority
speaking_development_priority
primary_goal
recommended_courses
recommended_materials
weekly_plan
practice_tasks
manager_notes
expected_next_level
review_after_days
```

Example roadmap style:

```text
Current level: B1
Goal: Build toward B2 workplace communication.
Priority: Speaking fluency and professional tone.
Recommended LMS courses: Client Communication Basics, Workplace Presentation Practice.
Practice focus: weekly update summaries, clarification requests, short client-response role plays.
Review period: 4-6 weeks.
```

### Admin UI For Roadmaps

Future admin UI should allow L&D/admin users to:

- configure roadmap categories,
- map LMS courses to CEFR levels and skills,
- upload or register additional roadmap material,
- preview generated roadmap templates,
- regenerate a candidate roadmap after new course/content mapping is added,
- mark roadmap recommendations as active/inactive.

### Candidate And Manager Views

Candidate view should show:

- CEFR result summary,
- personal strengths,
- development priorities,
- recommended courses/materials,
- practical next steps.

Manager/L&D view should show:

- candidate roadmap,
- recommended intervention category,
- course recommendations,
- suggested coaching focus,
- confidence or review flags.

### Data Storage

Add future tables such as:

```text
local_cefrplacement_roadmap
local_cefrplacement_roadmap_item
local_cefrplacement_course_map
local_cefrplacement_resource_map
```

Possible roadmap fields:

```text
id
assessmentid
userid
attemptid
overallcefr
listeningcefr
speakingcefr
roadmapjson
status
timecreated
timemodified
```

Possible course/resource mapping fields:

```text
id
courseid/resourceid
cefrlevel
section
skilltag
priority
enabled
timecreated
timemodified
```

### Phase 3 Acceptance Criteria

- AI can generate a candidate roadmap from Phase 2 assessment results.
- Roadmap uses CEFR level, section scores, and descriptor-level feedback.
- Roadmap can recommend existing LMS courses.
- Roadmap can include additional admin-provided material.
- Admin can configure course/resource mappings later without code changes.
- Candidate view is supportive and development-focused, not punitive.
- Manager/L&D view gives practical coaching and learning recommendations.
- Phase 3 does not alter Phase 2 grading results.

## Recommended Implementation Order

Phase 1 is the registry/report foundation. Phase 2 should start from the current Phase 1 implementation and add the full descriptor-based evaluation engine.

### Phase 1 Foundation Already Completed Or In Progress

1. Add assessment registry table.
2. Add assessment management page.
3. Migrate existing quiz ID settings into registry.
4. Update AI observer to check registry.
5. Update report page to select an assessment.
6. Update user breakdown and exports to include selected assessment.

### Phase 2 Build Order

Phase 3 roadmap functionality is intentionally excluded from this build order until Phase 2 evaluation is stable.

1. Add `local_cefrplacement_question_map` for per-slot CEFR mapping.
2. Add `local_cefrplacement_descriptors` for listening and speaking descriptors.
3. Seed default descriptors from `Final Test.docx`:
   - Listening MCQ.
   - Listening multi-select.
   - Listening short answer.
   - Listening long/open answer.
   - RecordRTC listening comprehension.
   - RecordRTC speaking.
   - Fixed-text speaking for Read Aloud / Repeat Sentence.
4. Add `Manage assessments > Configure questions` UI.
5. Auto-suggest mappings from Moodle question type, but allow admin override.
6. Store item IDs, CEFR bands, expected answers, and content markers per mapped question.
7. Generalize evaluation records into `local_cefrplacement_eval` or equivalent.
8. Refactor evaluator task from speaking-only to full mapped-question evaluation.
9. Skip AI for MCQ and read Moodle grade into CEFR evaluation records.
10. Add rule-based multi-select scoring if Moodle scoring cannot match the CEFR rule.
11. Add AI semantic scoring for short answer and long/open answer responses.
12. Add RecordRTC listening mode that transcribes audio but scores comprehension, not speaking production.
13. Replace the current speaking scoring model with the five speaking descriptors from `Final Test.docx`.
14. Add the fixed-text exception for Read Aloud and Repeat Sentence prompts.
15. Add AI confidence, flags, brief rationale, and descriptor-level feedback storage.
16. Recompute Moodle question and quiz grades after AI-required items are graded.
17. Update reports to use question mapping and generalized evaluation records.
18. Add strengths, development areas, split-profile warning, role readiness, and confidence flag reporting.
19. Add `Evaluate existing attempts` backfill action.
20. Add moderation flags for poor audio, too-short responses, off-topic answers, low confidence, and borderline CEFR results.

## Key Decision

Do not automatically evaluate every quiz that contains RecordRTC or AI-gradeable questions.

Only quizzes explicitly enabled as CEFR assessments should be evaluated and reported.

This prevents accidental grading of practice quizzes, teacher tests, demos, and unrelated activities.

