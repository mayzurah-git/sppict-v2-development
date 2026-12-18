<?php

namespace Tests\Unit;

use App\Enums\ScheduleStatus;
use App\Services\ProgressCalculator;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * SP4 + KP2: pengiraan kemajuan tulen. Tiada pangkalan data.
 *
 * - Sebenar: Σ pemberat aktiviti siap ÷ Σ pemberat fasa (Model 2: berkadar), projek = purata sama rata fasa.
 * - Dirancang (KP2, K13): peratus masa berlalu dalam Tempoh Projek; tiada tarikh sasaran aktiviti (K12).
 */
class ProgressCalculatorTest extends TestCase
{
    private ProgressCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new ProgressCalculator();
    }

    public function test_planned_follows_elapsed_time_in_project_period(): void
    {
        $start = Carbon::parse('2027-01-01');
        $end = Carbon::parse('2027-12-31');   // 364 hari

        $this->assertSame(0.0, $this->calculator->plannedByTime(Carbon::parse('2026-12-01'), $start, $end), 'Sebelum Tarikh Mula');
        $this->assertSame(0.0, $this->calculator->plannedByTime(Carbon::parse('2027-01-01'), $start, $end), 'Pada Tarikh Mula');
        $this->assertSame(50.0, $this->calculator->plannedByTime(Carbon::parse('2027-07-02'), $start, $end), '182 / 364 hari');
        $this->assertSame(100.0, $this->calculator->plannedByTime(Carbon::parse('2027-12-31'), $start, $end), 'Pada Tarikh Tamat');
        $this->assertSame(100.0, $this->calculator->plannedByTime(Carbon::parse('2028-06-01'), $start, $end), 'Selepas Tarikh Tamat');
        $this->assertNull($this->calculator->plannedByTime(Carbon::parse('2027-06-01'), null, $end), 'Tiada Tempoh Projek');
    }

    public function test_k13_example_half_period_elapsed_with_30_percent_actual_is_red(): void
    {
        // Contoh KP2 K13: 6 daripada 12 bulan berlalu (50%), kemajuan sebenar 30% -> varians −20 (Merah).
        $phase = [$this->activity(30, '2027-03-01'), $this->activity(70)];

        $result = $this->calculator->compute([1 => $phase], Carbon::parse('2027-07-02'), Carbon::parse('2027-01-01'), Carbon::parse('2027-12-31'));

        $this->assertSame(30.0, $result->actual);
        $this->assertSame(50.0, $result->planned);
        $this->assertSame(-20.0, $result->variance());
        $this->assertSame(ScheduleStatus::Late, $result->status());
        $this->assertSame('RED', $result->indicator());
    }

    public function test_ahead_of_time_is_green(): void
    {
        $phase = [$this->activity(5, '2027-01-10'), $this->activity(10, '2027-02-01'), $this->activity(5, '2027-02-15'), $this->activity(80)];

        $result = $this->calculator->compute([1 => $phase], Carbon::parse('2027-02-20'), Carbon::parse('2027-01-01'), Carbon::parse('2027-12-31'));

        $this->assertSame(20.0, $result->actual);
        $this->assertSame(13.74, $result->planned);   // 50 / 364 hari
        $this->assertSame(ScheduleStatus::Ahead, $result->status());
        $this->assertSame('GREEN', $result->indicator());
    }

    public function test_phases_are_averaged_with_proportional_phase_and_share_planned_value(): void
    {
        // Fasa 1: semua aktiviti Templat D (100), siap 5+10+5+5+5+30 = 60.
        $phase1 = [];
        foreach ([5, 10, 5, 5, 5, 30] as $weight) {
            $phase1[] = $this->activity($weight, '2027-01-15');
        }
        foreach ([20, 10, 5, 5] as $weight) {
            $phase1[] = $this->activity($weight);
        }
        // Fasa 2: Pembangunan (30, siap), UAT/PAT (20), FAT (10): jumlah 60, berkadar => 50%.
        $phase2 = [$this->activity(30, '2027-06-01'), $this->activity(20), $this->activity(10)];

        $result = $this->calculator->compute([1 => $phase1, 2 => $phase2], Carbon::parse('2027-07-02'), Carbon::parse('2027-01-01'), Carbon::parse('2027-12-31'));

        $this->assertSame(60.0, $result->phases[1]->actual);
        $this->assertSame(50.0, $result->phases[2]->actual);
        $this->assertSame(55.0, $result->actual);
        $this->assertSame(50.0, $result->phases[1]->planned);
        $this->assertSame(50.0, $result->phases[2]->planned);
        $this->assertSame(50.0, $result->planned);
        $this->assertSame(5.0, $result->variance());
    }

    public function test_completion_after_evaluation_date_is_not_counted(): void
    {
        $phase = [$this->activity(30, '2027-03-10'), $this->activity(70)];
        [$start, $end] = [Carbon::parse('2027-01-01'), Carbon::parse('2027-12-31')];

        $this->assertSame(0.0, $this->calculator->compute([1 => $phase], Carbon::parse('2027-03-09'), $start, $end)->actual);
        $this->assertSame(30.0, $this->calculator->compute([1 => $phase], Carbon::parse('2027-03-10'), $start, $end)->actual);

        // Masa berlalu tanpa kemas kini: sebenar kekal, dirancang meningkat hingga 100, varians menjadi negatif.
        $later = $this->calculator->compute([1 => $phase], Carbon::parse('2027-12-31'), $start, $end);
        $this->assertSame(30.0, $later->actual);
        $this->assertSame(100.0, $later->planned);
        $this->assertSame(-70.0, $later->variance());
        $this->assertSame('RED', $later->indicator());
    }

    public function test_no_project_period_gives_no_planned_value(): void
    {
        // Rekod sejarah v1 / projek tanpa Tempoh Projek: kemajuan sebenar sahaja.
        $phase = [$this->activity(40, '2020-03-01'), $this->activity(60)];

        $result = $this->calculator->compute([1 => $phase], Carbon::parse('2027-01-01'));

        $this->assertSame(40.0, $result->actual);
        $this->assertNull($result->planned);
        $this->assertNull($result->variance());
        $this->assertNull($result->status());
        $this->assertNull($result->indicator());
    }

    public function test_rounding_and_average_from_unrounded_phase_values(): void
    {
        // Fasa 1: 20 / 60 = 33.333…; Fasa 2: 40 / 60 = 66.666…; purata tepat 50.00.
        $phase1 = [$this->activity(20, '2027-01-01'), $this->activity(40)];
        $phase2 = [$this->activity(40, '2027-01-01'), $this->activity(20)];

        $result = $this->calculator->compute([1 => $phase1, 2 => $phase2], Carbon::parse('2027-02-01'));

        $this->assertSame(33.33, $result->phases[1]->actual);
        $this->assertSame(66.67, $result->phases[2]->actual);
        $this->assertSame(50.0, $result->actual);
    }

    public function test_schedule_status_thresholds(): void
    {
        $this->assertSame([ScheduleStatus::Ahead, 'GREEN'], [ScheduleStatus::fromVariance(5.0), ScheduleStatus::indicatorFor(5.0)]);
        $this->assertSame([ScheduleStatus::OnTrack, 'GREEN'], [ScheduleStatus::fromVariance(0.0), ScheduleStatus::indicatorFor(0.0)]);
        $this->assertSame([ScheduleStatus::Late, 'AMBER'], [ScheduleStatus::fromVariance(-0.01), ScheduleStatus::indicatorFor(-0.01)]);
        $this->assertSame('AMBER', ScheduleStatus::indicatorFor(-19.99));
        $this->assertSame('RED', ScheduleStatus::indicatorFor(-20.0));
        $this->assertSame('RED', ScheduleStatus::indicatorFor(-55.5));
    }

    public function test_empty_structure(): void
    {
        $result = $this->calculator->compute([], Carbon::parse('2027-01-01'), Carbon::parse('2027-01-01'), Carbon::parse('2027-12-31'));

        $this->assertSame(0.0, $result->actual);
        $this->assertNull($result->planned);
    }

    private function activity(float $weight, ?string $completedOn = null): array
    {
        return [
            'weight' => $weight,
            'is_completed' => $completedOn !== null,
            'actual_completion_date' => $completedOn ? Carbon::parse($completedOn) : null,
        ];
    }
}
