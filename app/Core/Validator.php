<?php

namespace App\Core;

class Validator
{
    private array $errors = [];

    /**
     * Validate an array of data against rules.
     * Rules format: ['field' => 'required|numeric|min:1|max:100', ...]
     */
    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $rulesList = explode('|', $ruleString);
            $value = $data[$field] ?? null;

            foreach ($rulesList as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }

        return empty($this->errors);
    }

    private function applyRule(string $field, $value, string $rule): void
    {
        // Parse rule with parameter, e.g. min:1
        $parts = explode(':', $rule, 2);
        $ruleName = $parts[0];
        $param = $parts[1] ?? null;

        switch ($ruleName) {
            case 'required':
                if ($value === null || $value === '') {
                    $this->errors[$field][] = ucfirst($field) . ' is required.';
                }
                break;

            case 'numeric':
                if ($value !== null && $value !== '' && !is_numeric($value)) {
                    $this->errors[$field][] = ucfirst($field) . ' must be a number.';
                }
                break;

            case 'integer':
                if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->errors[$field][] = ucfirst($field) . ' must be an integer.';
                }
                break;

            case 'min':
                if ($value !== null && $value !== '' && (float) $value < (float) $param) {
                    $this->errors[$field][] = ucfirst($field) . ' must be at least ' . $param . '.';
                }
                break;

            case 'max':
                if ($value !== null && $value !== '' && (float) $value > (float) $param) {
                    $this->errors[$field][] = ucfirst($field) . ' must not exceed ' . $param . '.';
                }
                break;

            case 'email':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = ucfirst($field) . ' must be a valid email address.';
                }
                break;

            case 'date':
                if ($value !== null && $value !== '' && !$this->isValidDate($value)) {
                    $this->errors[$field][] = ucfirst($field) . ' must be a valid date (YYYY-MM-DD).';
                }
                break;

            case 'time':
                if ($value !== null && $value !== '' && !$this->isValidTime($value)) {
                    $this->errors[$field][] = ucfirst($field) . ' must be a valid time (HH:MM or HH:MM:SS).';
                }
                break;

            case 'in':
                if ($value !== null && $value !== '') {
                    $allowed = explode(',', $param);
                    if (!in_array($value, $allowed)) {
                        $this->errors[$field][] = ucfirst($field) . ' must be one of: ' . implode(', ', $allowed) . '.';
                    }
                }
                break;

            case 'min_length':
                if ($value !== null && $value !== '' && strlen($value) < (int) $param) {
                    $this->errors[$field][] = ucfirst($field) . ' must be at least ' . $param . ' characters.';
                }
                break;

            case 'unique':
                // Format: unique:table,column,except_id
                $parts = explode(',', $param);
                $table = $parts[0];
                $column = $parts[1] ?? $field;
                $exceptId = $parts[2] ?? null;

                $db = Database::getInstance();
                if ($exceptId !== null) {
                    $existing = $db->fetchOne(
                        "SELECT id FROM {$table} WHERE {$column} = ? AND id != ?",
                        [$value, $exceptId]
                    );
                } else {
                    $existing = $db->fetchOne(
                        "SELECT id FROM {$table} WHERE {$column} = ?",
                        [$value]
                    );
                }

                if ($existing) {
                    $this->errors[$field][] = ucfirst($field) . ' is already taken.';
                }
                break;
        }
    }

    private function isValidDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    private function isValidTime(string $time): bool
    {
        $t = \DateTime::createFromFormat('H:i', $time);
        if ($t && $t->format('H:i') === $time) {
            return true;
        }
        $t = \DateTime::createFromFormat('H:i:s', $time);
        return $t && $t->format('H:i:s') === $time;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return empty($this->errors) ? null : reset($this->errors)[0];
    }
}