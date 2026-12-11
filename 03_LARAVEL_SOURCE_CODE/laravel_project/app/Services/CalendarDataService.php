<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class CalendarDataService
{
    private const MONDAY = 1;

    public function upcomingHolidays(Carbon $today): Collection
    {
        $nationalHolidays = collect(config('holidays.philippines', []))
            ->map(function (array $holiday) use ($today): array {
                $date = $this->holidayDate($holiday, $today->year);

                if ($date->lt($today)) {
                    $date = $this->holidayDate($holiday, $today->year + 1);
                }

                return [
                    'name' => $holiday['name'],
                    'date' => $date->toDateString(),
                    'display_date' => $date->format('M j'),
                ];
            });

        $companyHolidays = DB::table('company_holidays')
            ->whereDate('holiday_date', '>=', $today->toDateString())
            ->orderBy('holiday_date')
            ->get(['name', 'holiday_date', 'type'])
            ->map(static function (stdClass $holiday): array {
                $date = Carbon::parse((string) $holiday->holiday_date);

                return [
                    'name' => $holiday->name,
                    'date' => $date->toDateString(),
                    'display_date' => $date->format('M j'),
                    'source' => 'Company',
                    'type' => $holiday->type,
                ];
            });

        return $nationalHolidays
            ->concat($companyHolidays)
            ->sortBy('date')
            ->values();
    }

    public function employeeBirthdays(User $user, Carbon $today): Collection
    {
        $birthdayDates = $this->birthdayDates($today);

        return DB::table('users')
            ->where('role', 'employee')
            ->where('id', '!=', $user->getKey())
            ->whereNotNull('date_of_birth')
            ->get(['id', 'name', 'date_of_birth'])
            ->map(function (stdClass $employee) use ($birthdayDates): ?array {
                $dateOfBirth = Carbon::parse((string) $employee->date_of_birth);
                $birthday = $birthdayDates[$dateOfBirth->format('m-d')] ?? null;

                if (! $birthday) {
                    return null;
                }

                return [
                    'name' => $employee->name,
                    'date' => $birthday->toDateString(),
                    'display_date' => $dateOfBirth->format('M j'),
                    'tooltip_date' => $dateOfBirth->format('F j'),
                    'notification_source' => 'employee-'.$employee->id,
                ];
            })
            ->filter()
            ->sortBy('date')
            ->values();
    }

    public function profileBirthdays(User $user, Carbon $today): Collection
    {
        $birthdayDates = $this->birthdayDates($today);
        $rememberedBirthdays = DB::table('remembered_birthdays')
            ->where('user_id', $user->getKey())
            ->get(['id', 'name', 'birthday_date'])
            ->map(function (stdClass $rememberedBirthday) use ($birthdayDates): ?array {
                $dateOfBirth = Carbon::parse((string) $rememberedBirthday->birthday_date);
                $birthday = $birthdayDates[$dateOfBirth->format('m-d')] ?? null;

                if (! $birthday) {
                    return null;
                }

                return [
                    'name' => $rememberedBirthday->name,
                    'date' => $birthday->toDateString(),
                    'display_date' => $dateOfBirth->format('M j'),
                    'tooltip_date' => $dateOfBirth->format('F j, Y'),
                    'remembered_id' => $rememberedBirthday->id,
                    'notification_source' => 'reminder-'.$rememberedBirthday->id,
                ];
            })
            ->filter();

        return $this->employeeBirthdays($user, $today)
            ->concat($rememberedBirthdays)
            ->sortBy('date')
            ->values();
    }

    private function birthdayDates(Carbon $today): array
    {
        $dates = [];

        for ($dayOffset = 0; $dayOffset <= 365; $dayOffset++) {
            $date = $today->copy()->addDays($dayOffset);
            $monthAndDay = $date->format('m-d');
            $dates[$monthAndDay] ??= $date;
        }

        return $dates;
    }

    private function holidayDate(array $holiday, int $year): Carbon
    {
        if (($holiday['rule'] ?? null) === 'last_monday_august') {
            $date = Carbon::create($year, 8, 31, 0, 0, 0, 'Asia/Manila');

            while ($date->dayOfWeekIso !== self::MONDAY) {
                $date->subDay();
            }

            return $date;
        }

        if (($holiday['rule'] ?? null) === 'maundy_thursday') {
            return $this->easterSunday($year)->subDays(3);
        }

        if (($holiday['rule'] ?? null) === 'good_friday') {
            return $this->easterSunday($year)->subDays(2);
        }

        return Carbon::create($year, $holiday['month'], $holiday['day'], 0, 0, 0, 'Asia/Manila');
    }

    private function easterSunday(int $year): Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $dateOffset = $h + $l - 7 * $m + 114;

        return Carbon::create($year, intdiv($dateOffset, 31), $dateOffset % 31 + 1, 0, 0, 0, 'Asia/Manila');
    }
}
