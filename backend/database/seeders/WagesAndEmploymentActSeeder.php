<?php

namespace Database\Seeders;

use App\Models\Puzzle;
use App\Models\PuzzleClue;
use App\Services\GridBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * From WAGES_PUZZLE.docx and EMPLOYMENT_ACT_PUZZLE.docx (answers come from each
 * document's own answer key; positions were read off its grid image).
 *
 *  - "Wages Puzzle" is added (skipped if a puzzle with that title already exists).
 *  - "Employment Act Puzzle" is UPDATED IN PLACE: same puzzle, same QR link, but the
 *    grid and clues are replaced. Games already played on the old layout are cleared,
 *    because their saved answers no longer match the new grid. Running this again
 *    does nothing once the update has been applied.
 */
class WagesAndEmploymentActSeeder extends Seeder
{
    public function run(): void
    {
        $this->createIfMissing($this->wages());
        $this->updateEmploymentAct($this->employmentAct());
    }

    private function createIfMissing(array $def): void
    {
        if (Puzzle::where('title', $def['title'])->exists()) {
            return;
        }

        GridBuilder::build($def['clues'], $def['rows'], $def['cols']);

        DB::transaction(function () use ($def) {
            $puzzle = Puzzle::create([
                'title' => $def['title'],
                'category' => $def['category'],
                'rows' => $def['rows'],
                'cols' => $def['cols'],
                'is_published' => true,
            ]);
            $this->writeClues($puzzle, $def['clues']);
        });
    }

    private function updateEmploymentAct(array $def): void
    {
        $puzzle = Puzzle::where('title', $def['title'])->first();

        if (!$puzzle) {
            $this->createIfMissing($def);
            return;
        }

        // Already updated on an earlier deploy: leave it (and any later admin edits) alone.
        if ($puzzle->clues()->where('answer', 'DEDUCTION')->exists()) {
            return;
        }

        GridBuilder::build($def['clues'], $def['rows'], $def['cols']);

        DB::transaction(function () use ($puzzle, $def) {
            $puzzle->sessions()->delete();
            $puzzle->update(['rows' => $def['rows'], 'cols' => $def['cols']]);
            $puzzle->clues()->delete();
            $this->writeClues($puzzle, $def['clues']);
        });
    }

    private function writeClues(Puzzle $puzzle, array $clues): void
    {
        foreach ($clues as $c) {
            PuzzleClue::create([
                'puzzle_id' => $puzzle->id,
                'number' => $c['number'],
                'direction' => $c['direction'],
                'start_row' => $c['start_row'],
                'start_col' => $c['start_col'],
                'answer' => GridBuilder::cleanAnswer($c['answer']),
                'clue_text' => $c['clue_text'],
            ]);
        }
    }

    private function wages(): array
    {
        return [
            'title' => 'Wages Puzzle',
            'category' => 'Payroll',
            'rows' => 15,
            'cols' => 15,
            'clues' => [
                ['number' => 1, 'direction' => 'across', 'start_row' => 1, 'start_col' => 6, 'answer' => 'GRATUITY',
                    'clue_text' => '___ payable on discharge or retirement is excluded from wages under S.2 EA, the EPF Act and the SOCSO Act.'],
                ['number' => 2, 'direction' => 'across', 'start_row' => 4, 'start_col' => 0, 'answer' => 'SUBSISTENCE',
                    'clue_text' => '___ allowance: money paid for expenses such as meals and accommodation incurred in carrying out work; excluded from wages under S.2.'],
                ['number' => 3, 'direction' => 'across', 'start_row' => 7, 'start_col' => 7, 'answer' => 'INTEREST',
                    'clue_text' => 'S.27 forbids charging ___ on an advance not exceeding one month’s wages.'],
                ['number' => 4, 'direction' => 'across', 'start_row' => 9, 'start_col' => 0, 'answer' => 'SEVEN',
                    'clue_text' => 'Wages must be paid within ___ days after the end of the wage period.'],
                ['number' => 5, 'direction' => 'across', 'start_row' => 10, 'start_col' => 9, 'answer' => 'GROSS',
                    'clue_text' => '___ salary: basic salary plus all other payments, before any deductions.'],
                ['number' => 6, 'direction' => 'across', 'start_row' => 13, 'start_col' => 0, 'answer' => 'OVERTIME',
                    'clue_text' => '___ payment is not subject to EPF contribution, but is included in wages under the SOCSO Act.'],
                ['number' => 1, 'direction' => 'down', 'start_row' => 0, 'start_col' => 1, 'answer' => 'CHEQUE',
                    'clue_text' => 'On the employee’s written request and with DG approval, wages may be paid in legal tender or by ___.'],
                ['number' => 2, 'direction' => 'down', 'start_row' => 0, 'start_col' => 4, 'answer' => 'COMMISSION',
                    'clue_text' => 'Counts as wages under S.2 and for ORP, but is excluded from First Schedule wages used to decide who can claim OT. - _________'],
                ['number' => 3, 'direction' => 'down', 'start_row' => 0, 'start_col' => 7, 'answer' => 'TRAVELLING',
                    'clue_text' => '___ allowance is excluded from wages under S.2 EA, the EPF Act 1991 and the SOCSO Act 1969.'],
                ['number' => 4, 'direction' => 'down', 'start_row' => 4, 'start_col' => 14, 'answer' => 'FIFTY',
                    'clue_text' => 'Total deductions must not exceed ___ per cent of that month’s wages, subject to stated exceptions.'],
                ['number' => 5, 'direction' => 'down', 'start_row' => 6, 'start_col' => 11, 'answer' => 'PROMOTION',
                    'clue_text' => 'A decision that is at the absolute prerogative of Management; the EA 1955 does not regulate it. - ________ (starts with P)'],
                ['number' => 6, 'direction' => 'down', 'start_row' => 7, 'start_col' => 2, 'answer' => 'ADVANCE',
                    'clue_text' => 'Must not exceed wages earned in the preceding month, unless for buying computer, medical, educational or pending SOCSO claim, or with DG approval. - ____________'],
            ],
        ];
    }

    private function employmentAct(): array
    {
        return [
            'title' => 'Employment Act Puzzle',
            'category' => 'Employment Act',
            'rows' => 19,
            'cols' => 19,
            'clues' => [
                ['number' => 1, 'direction' => 'across', 'start_row' => 0, 'start_col' => 7, 'answer' => 'DEDUCTION',
                    'clue_text' => 'Under s.24, the total of these in a month must not exceed 50% of that month’s wages. - __________'],
                ['number' => 2, 'direction' => 'across', 'start_row' => 2, 'start_col' => 1, 'answer' => 'SUSPENSION',
                    'clue_text' => 'For the purpose of a due inquiry, the employer may impose this for not more than 2 weeks, paying not less than half wages (s.14(2)) - _________'],
                ['number' => 3, 'direction' => 'across', 'start_row' => 4, 'start_col' => 3, 'answer' => 'MATERNITY',
                    'clue_text' => '98 consecutive days’ paid leave for each confinement (s.37) - _________'],
                ['number' => 4, 'direction' => 'across', 'start_row' => 6, 'start_col' => 0, 'answer' => 'CONFINEMENT',
                    'clue_text' => 'Parturition after at least 22 weeks of pregnancy, to which maternity leave is entitled. (s.2) - ___________'],
                ['number' => 5, 'direction' => 'across', 'start_row' => 9, 'start_col' => 6, 'answer' => 'HARASSMENT',
                    'clue_text' => 'On receiving a complaint of sexual _____, the employer must inquire into it within 30 days, or inform the complainant in writing of the reason for refusing (s.81B).'],
                ['number' => 6, 'direction' => 'across', 'start_row' => 11, 'start_col' => 10, 'answer' => 'DOWNGRADE',
                    'clue_text' => 'Under s.14(1)(b), after due inquiry, the employer may ___ the employee instead of dismissing him.'],
                ['number' => 7, 'direction' => 'across', 'start_row' => 13, 'start_col' => 2, 'answer' => 'RETRENCHMENT',
                    'clue_text' => 'The employer files the PK Form to notify the Labour Office of this exercise; it is a notification, not a request for approval. - _________'],
                ['number' => 8, 'direction' => 'across', 'start_row' => 18, 'start_col' => 5, 'answer' => 'REGISTER',
                    'clue_text' => 'Under s.61, every employer must prepare and keep an employees’ _____ at the place of employment (8)'],
                ['number' => 1, 'direction' => 'down', 'start_row' => 0, 'start_col' => 7, 'answer' => 'DISCRIMINATION',
                    'clue_text' => 'Under s.69F, the Director General may inquire into and decide disputes on ________ in employment.'],
                ['number' => 2, 'direction' => 'down', 'start_row' => 6, 'start_col' => 13, 'answer' => 'INDEMNITY',
                    'clue_text' => 'Under s.13(1), ______ is a sum equal to the wages for the notice period, paid to terminate contract in lieu of notice.'],
                ['number' => 3, 'direction' => 'down', 'start_row' => 7, 'start_col' => 15, 'answer' => 'PATERNITY',
                    'clue_text' => '7 consecutive days’ paid leave for a married male employee, up to 5 confinements (s.60FA) - ________'],
                ['number' => 4, 'direction' => 'down', 'start_row' => 7, 'start_col' => 18, 'answer' => 'ELEVEN',
                    'clue_text' => 'Minimum _______ days of paid public holidays a year under s.60D, five of them compulsory.'],
                ['number' => 5, 'direction' => 'down', 'start_row' => 11, 'start_col' => 3, 'answer' => 'FLEXIBLE',
                    'clue_text' => 'An employee may apply in writing for a _____ working arrangement, and the employer must decide within 60 days whether to approve or reject (ss.60P–60Q).'],
                ['number' => 6, 'direction' => 'down', 'start_row' => 11, 'start_col' => 11, 'answer' => 'OVERTIME',
                    'clue_text' => '_______ is limited to a total of 104 hours in any one month, which exclude work on rest days and public holidays.'],
                ['number' => 7, 'direction' => 'down', 'start_row' => 12, 'start_col' => 9, 'answer' => 'SHIFT',
                    'clue_text' => 'Under s.60C, employees on ____ work may not work beyond 45 hours a week, and not more than 12 hours in any one day.'],
                ['number' => 8, 'direction' => 'down', 'start_row' => 13, 'start_col' => 5, 'answer' => 'ROSTER',
                    'clue_text' => '______ of Company’s observed paid public holidays must be displayed conspicuously before the start of each year (s.60D(1A)).'],
            ],
        ];
    }
}
