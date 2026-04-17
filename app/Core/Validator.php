<?php

namespace Core;
use App\Support\Query;

class Validator
{
    protected $data;
    protected $errors = [];

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function validate($rules)
    {
        foreach ($rules as $field => $ruleString) {

            $rulesArr = explode('|', $ruleString);
            $value = trim($this->data[$field] ?? '');

            foreach ($rulesArr as $rule) {

                if ($rule === 'required' && $value === '') {
                    $this->errors[$field][] = 'This field is required.';
                }

                if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = 'Invalid email address.';
                }

                if ($rule === 'string' && !is_string($value)) {
                    $this->errors[$field][] = 'Invalid value.';
                }

                if (str_starts_with($rule, 'min:')) {
                    $min = (int) str_replace('min:', '', $rule);
                    if (strlen($value) < $min) {
                        $this->errors[$field][] = "Minimum {$min} characters.";
                    }
                }

                if ($rule === 'confirmed') {
                    if (($this->data[$field] ?? '') !== ($this->data[$field . '_confirmation'] ?? '')) {
                        $this->errors[$field][] = 'Passwords do not match.';
                    }
                }

                if (str_starts_with($rule, 'unique:')) {
                    $parts    = explode(',', str_replace('unique:', '', $rule));
                    $table    = $parts[0] ?? null;
                    $column   = $parts[1] ?? $field;
                    $ignoreId = $parts[2] ?? null;

                    if ($table && $value !== '') {
                        $query = Query::table($table)->where($column, $value);

                        if ($ignoreId) {
                            $query = $query->where('id', '!=', $ignoreId);
                        }

                        $exists = $query->first();

                        if ($exists) {
                            $this->errors[$field][] = ucfirst(str_replace('_', ' ', $column)) . ' is already taken.';
                        }
                    }
                }

            }
        }

        return empty($this->errors);
    }

    public function errors()
    {
        return $this->errors;
    }
}