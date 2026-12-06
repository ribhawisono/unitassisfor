<?php

namespace App\Services;

use App\Models\AcademicModule;

class ExamSemester
{
    private array $titles = [];
    private array $codes = [];

    public function __construct()
    {
        foreach ([ContentMigration::legacy('kurikulum'), AcademicModule::curriculum()] as $curriculum) {
            foreach ($curriculum as $term) {
                foreach ($term['courses'] as $course) {
                    $semester = (int) $term['semester'];
                    $name = $course['name'];
                    $this->codes[$this->key($course['code'])] = $semester;
                    $this->titles[$this->key($name)] = $semester;
                    if (preg_match('/^Mata Kuliah Pilihan \((.+)\)$/iu', $name, $matches)) {
                        foreach (explode('/', $matches[1]) as $elective) {
                            $this->titles[$this->key($elective)] = $semester;
                        }
                    }
                }
            }
        }
        $this->titles['sistem informasi geografis sig'] = 7;
        $this->titles['tata kelola teknologi informasi'] = 5;
        $this->codes['kk33b330'] = 5;
    }

    private function key(string $value): string
    {
        return trim(preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($value)));
    }

    public function resolve(string $title, string $code): ?int
    {
        return $this->titles[$this->key($title)] ?? $this->codes[$this->key($code)] ?? null;
    }
}
