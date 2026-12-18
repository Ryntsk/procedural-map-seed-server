<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MapParamsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Сид из пути (/maps/{seed}, /api/maps/{seed}); в поиске он приходит из query.
        if ($this->route('seed') !== null) {
            $this->merge(['seed' => $this->route('seed')]);
        }
    }

    public function rules(): array
    {
        return [
            'seed' => ['required', 'integer'],
            'x' => ['sometimes', 'integer'],
            'y' => ['sometimes', 'integer'],
            'width' => ['sometimes', 'integer', 'between:1,100'],
            'height' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    public function messages(): array
    {
        return [
            'seed.required' => 'Сид: укажите число, например 42.',
            'seed.integer' => 'Сид: нужно целое число в пределах 64-битных целых.',
            'x.integer' => 'Координата X: нужно целое число.',
            'y.integer' => 'Координата Y: нужно целое число.',
            'width.integer' => 'Ширина: нужно целое число.',
            'width.between' => 'Ширина: от 1 до 100 клеток.',
            'height.integer' => 'Высота: нужно целое число.',
            'height.between' => 'Высота: от 1 до 100 клеток.',
        ];
    }

    /**
     * Проверяет, что вся область помещается в целые числа PHP.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $errors = $validator->errors();

            if (! $errors->hasAny(['x', 'width'])) {
                $x = (int) $this->input('x', 0);
                $width = (int) $this->input('width', 40);

                if ($x > PHP_INT_MAX - ($width - 1)) {
                    $errors->add('x', 'Координата X: при этой ширине правый край области выходит за пределы целых чисел. Уменьшите X или ширину.');
                }
            }

            if (! $errors->hasAny(['y', 'height'])) {
                $y = (int) $this->input('y', 0);
                $height = (int) $this->input('height', 20);

                if ($y > PHP_INT_MAX - ($height - 1)) {
                    $errors->add('y', 'Координата Y: при этой высоте нижний край области выходит за пределы целых чисел. Уменьшите Y или высоту.');
                }
            }
        });
    }

    /**
     * @return array{seed: int, x: int, y: int, width: int, height: int}
     */
    public function validatedMap(): array
    {
        $data = $this->validated();

        return [
            'seed' => (int) $data['seed'],
            'x' => (int) ($data['x'] ?? 0),
            'y' => (int) ($data['y'] ?? 0),
            'width' => (int) ($data['width'] ?? 40),
            'height' => (int) ($data['height'] ?? 20),
        ];
    }
}