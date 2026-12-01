<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

class QuestionnaireAnswers
{
    public function validate(array $questions, array $input): array
    {
        $answers = [];
        $errors = [];
        $unknown = array_diff_key($input, array_column($questions, null, 'id'));
        if ($unknown !== []) {
            $errors['answers'] = 'Hay respuestas que no corresponden a esta versión.';
        }
        foreach ($questions as $question) {
            $id = $question['id'];
            $value = $input[$id] ?? null;
            if ($value === null || $value === '' || $value === []) {
                if ($question['required']) $errors['answers.'.$id] = 'Esta pregunta es obligatoria.';
                continue;
            }
            $settings = $question['settings'] ?? [];
            $options = array_column($question['options'], 'id');
            $answer = match ($question['type']) {
                'written' => $this->text($value, 1000),
                'long_text' => $this->text($value, 4000),
                'single_choice', 'dropdown', 'image_choice' => $this->option($value, $options),
                'multiple_choice' => $this->multiple($value, $options),
                'linear_scale' => $this->integer($value, $settings['min'] ?? 1, $settings['max'] ?? 5),
                'rating' => $this->integer($value, 1, $settings['stars'] ?? 5),
                'date' => $this->temporal($value, 'Y-m-d'),
                'time' => $this->temporal($value, 'H:i'),
                default => null,
            };
            if ($answer === null) {
                $errors['answers.'.$id] = 'Introduce una respuesta válida para esta pregunta.';
            } else {
                $answers[$id] = $answer;
            }
        }
        if ($errors !== []) throw ValidationException::withMessages($errors);
        return $answers;
    }

    private function text(mixed $input, int $max): ?string
    {
        return is_string($input) && trim($input) !== '' && mb_strlen($input) <= $max ? $input : null;
    }

    private function integer(mixed $input, int $min, int $max): ?int
    {
        if (!is_int($input) && (!is_string($input) || !preg_match('/^(0|[1-9][0-9]{0,17})$/D', $input))) return null;
        $value = (int) $input;
        return $value >= $min && $value <= $max ? $value : null;
    }

    private function option(mixed $input, array $options): ?int
    {
        $id = $this->integer($input, 1, PHP_INT_MAX);
        return in_array($id, $options, true) ? $id : null;
    }

    private function multiple(mixed $input, array $options): ?array
    {
        if (!is_array($input) || !array_is_list($input) || count($input) > count($options)) return null;
        $selected = array_map(fn ($value) => $this->option($value, $options), $input);
        if (in_array(null, $selected, true) || count(array_unique($selected)) !== count($selected)) return null;
        return array_values(array_intersect($options, $selected));
    }

    private function temporal(mixed $input, string $format): ?string
    {
        if (!is_string($input) || !preg_match('/^[0-9:-]{5,10}$/D', $input)) return null;
        $parsed = DateTimeImmutable::createFromFormat('!'.$format, $input);
        return $parsed && $parsed->format($format) === $input && !str_starts_with($input, '0000') ? $input : null;
    }
}
