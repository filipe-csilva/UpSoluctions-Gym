<?php

namespace App\Services;

use App\Models\Unit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class UnitExportService
{
    public function createSql(Unit $unit): string
    {
        $userIds = DB::table('users')->where('unit_id', $unit->id)->pluck('id')->all();
        $studentIds = $this->ids('student_profiles', 'user_id', $userIds);
        $enrollmentIds = $this->ids('enrollments', 'unit_id', [$unit->id]);
        $messageIds = $this->ids('messages', 'unit_id', [$unit->id]);
        $announcementIds = $this->ids('announcements', 'unit_id', [$unit->id]);
        $workoutPlanIds = $this->ids('workout_plans', 'student_id', $studentIds);
        $exerciseIds = $this->ids('workout_exercises', 'workout_plan_id', $workoutPlanIds, 'exercise_id');

        $tables = [
            'units' => $this->rows('units', 'id', [$unit->id]),
            'users' => DB::table('users')->whereIn('id', $userIds)->get([
                'id', 'name', 'email', 'unit_id', 'role', 'active', 'avatar_path', 'email_verified_at', 'created_at', 'updated_at',
            ])->map(fn (object $row): array => (array) $row)->all(),
            'student_profiles' => $this->rows('student_profiles', 'user_id', $userIds),
            'teacher_profiles' => $this->rows('teacher_profiles', 'user_id', $userIds),
            'employee_profiles' => $this->rows('employee_profiles', 'user_id', $userIds),
            'manager_unit' => $this->rows('manager_unit', 'unit_id', [$unit->id]),
            'plans' => $this->rows('plans', 'id', $this->ids('enrollments', 'unit_id', [$unit->id], 'plan_id')),
            'enrollments' => $this->rows('enrollments', 'unit_id', [$unit->id]),
            'financial_transactions' => $this->rows('financial_transactions', 'unit_id', [$unit->id]),
            'attendances' => $this->rows('attendances', 'unit_id', [$unit->id]),
            'physical_assessments' => $this->rows('physical_assessments', 'student_id', $studentIds),
            'workout_plans' => $this->rows('workout_plans', 'id', $workoutPlanIds),
            'workout_exercises' => $this->rows('workout_exercises', 'workout_plan_id', $workoutPlanIds),
            'exercises' => $this->rows('exercises', 'id', $exerciseIds),
            'announcements' => $this->rows('announcements', 'unit_id', [$unit->id]),
            'announcement_reads' => $this->rows('announcement_reads', 'announcement_id', $announcementIds),
            'messages' => $this->rows('messages', 'unit_id', [$unit->id]),
            'message_reads' => $this->rows('message_reads', 'message_id', $messageIds),
            'notifications' => $this->rows('notifications', 'notifiable_id', $userIds),
        ];

        if (Schema::hasTable('active_log')) {
            $tables['active_log'] = $this->rows('active_log', 'user_id', $userIds);
        }

        $sql = "-- Exportação da unidade {$unit->id} - ".str_replace('--', '', $unit->name)."\n";
        $sql .= '-- Gerado em '.now()->toIso8601String()."\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\nSTART TRANSACTION;\n\n";

        foreach ($tables as $table => $rows) {
            foreach ($rows as $row) {
                $columns = array_map(static fn (string $column): string => '`'.str_replace('`', '``', $column).'`', array_keys($row));
                $values = array_map(fn (mixed $value): string => $this->sqlValue($value), array_values($row));
                $sql .= 'INSERT INTO `'.$table.'` ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n";
            }
        }

        $sql .= "\nCOMMIT;\nSET FOREIGN_KEY_CHECKS=1;\n";
        $relativePath = 'exports/unit-'.$unit->id.'-'.Str::slug($unit->name).'-'.now()->format('Ymd-His').'.sql';
        Storage::disk('local')->put($relativePath, $sql);

        return Storage::disk('local')->path($relativePath);
    }

    public function create(Unit $unit): string
    {
        $userIds = DB::table('users')->where('unit_id', $unit->id)->pluck('id')->all();
        $studentIds = $this->ids('student_profiles', 'user_id', $userIds);
        $enrollmentIds = $this->ids('enrollments', 'unit_id', [$unit->id]);
        $messageIds = $this->ids('messages', 'unit_id', [$unit->id]);
        $announcementIds = $this->ids('announcements', 'unit_id', [$unit->id]);
        $workoutPlanIds = $this->ids('workout_plans', 'student_id', $studentIds);
        $exerciseIds = $this->ids('workout_exercises', 'workout_plan_id', $workoutPlanIds, 'exercise_id');

        $tables = [
            'units' => $this->rows('units', 'id', [$unit->id]),
            'users' => DB::table('users')->whereIn('id', $userIds)->get([
                'id', 'name', 'email', 'unit_id', 'role', 'active', 'avatar_path', 'email_verified_at', 'created_at', 'updated_at',
            ])->map(fn (object $row): array => (array) $row)->all(),
            'student_profiles' => $this->rows('student_profiles', 'user_id', $userIds),
            'teacher_profiles' => $this->rows('teacher_profiles', 'user_id', $userIds),
            'employee_profiles' => $this->rows('employee_profiles', 'user_id', $userIds),
            'manager_unit' => $this->rows('manager_unit', 'unit_id', [$unit->id]),
            'plans' => $this->rows('plans', 'id', $this->ids('enrollments', 'unit_id', [$unit->id], 'plan_id')),
            'enrollments' => $this->rows('enrollments', 'unit_id', [$unit->id]),
            'financial_transactions' => $this->rows('financial_transactions', 'unit_id', [$unit->id]),
            'attendances' => $this->rows('attendances', 'unit_id', [$unit->id]),
            'physical_assessments' => $this->rows('physical_assessments', 'student_id', $studentIds),
            'workout_plans' => $this->rows('workout_plans', 'id', $workoutPlanIds),
            'workout_exercises' => $this->rows('workout_exercises', 'workout_plan_id', $workoutPlanIds),
            'exercises' => $this->rows('exercises', 'id', $exerciseIds),
            'announcements' => $this->rows('announcements', 'unit_id', [$unit->id]),
            'announcement_reads' => $this->rows('announcement_reads', 'announcement_id', $announcementIds),
            'messages' => $this->rows('messages', 'unit_id', [$unit->id]),
            'message_reads' => $this->rows('message_reads', 'message_id', $messageIds),
            'notifications' => $this->rows('notifications', 'notifiable_id', $userIds),
        ];

        if (Schema::hasTable('active_log')) {
            $tables['active_log'] = $this->rows('active_log', 'user_id', $userIds);
        }

        $relativePath = 'exports/unit-'.$unit->id.'-'.Str::slug($unit->name).'-'.now()->format('Ymd-His').'.zip';
        Storage::disk('local')->makeDirectory('exports');
        $zipPath = Storage::disk('local')->path($relativePath);
        $archive = new ZipArchive;

        abort_unless($archive->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500, 'Não foi possível criar o arquivo de exportação.');
        $archive->addFromString('manifest.json', json_encode([
            'unit_id' => $unit->id,
            'unit_name' => $unit->name,
            'generated_at' => now()->toIso8601String(),
            'format' => 'json',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        foreach ($tables as $table => $rows) {
            $archive->addFromString($table.'.json', json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }

        $archive->close();

        return $zipPath;
    }

    /** @return list<int> */
    private function ids(string $table, string $column, array $values, string $select = 'id'): array
    {
        if ($values === [] || ! Schema::hasTable($table)) {
            return [];
        }

        return DB::table($table)->whereIn($column, $values)->pluck($select)->map(static fn (mixed $id): int => (int) $id)->all();
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $table, string $column, array $values): array
    {
        if ($values === [] || ! Schema::hasTable($table)) {
            return [];
        }

        return DB::table($table)->whereIn($column, $values)->get()->map(fn (object $row): array => (array) $row)->all();
    }

    private function sqlValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return DB::getPdo()->quote((string) $value);
    }
}
