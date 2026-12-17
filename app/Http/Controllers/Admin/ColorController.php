<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ColorController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $rawName = preg_replace('/\s+/u', ' ', trim((string) $request->input('name', ''))) ?? '';
        $rawHex = strtoupper(trim((string) $request->input('hex_code', '')));
        if ($rawHex !== '' && ! str_starts_with($rawHex, '#')) {
            $rawHex = '#' . $rawHex;
        }

        $request->merge([
            'name' => $rawName,
            'hex_code' => $rawHex,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', 'unique:colors,name'],
            'hex_code' => ['required', 'string', 'regex:/^#[0-9A-F]{6}$/'],
        ], [
            'name.required' => 'Vui lòng nhập tên màu sắc.',
            'name.min' => 'Tên màu sắc phải có ít nhất :min ký tự.',
            'name.max' => 'Tên màu sắc không được vượt quá :max ký tự.',
            'name.unique' => 'Tên màu sắc này đã tồn tại trong hệ thống.',
            'hex_code.required' => 'Vui lòng chọn mã màu hiển thị.',
            'hex_code.regex' => 'Mã màu phải theo định dạng HEX 6 ký tự (như #111827).',
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Tên màu sắc phải chứa chữ cái hoặc chữ số hợp lệ.',
                'errors' => ['name' => ['Tên màu sắc phải chứa chữ cái hoặc chữ số hợp lệ.']],
            ], 422);
        }

        if (Color::where('slug', $slug)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Màu sắc này đã tồn tại trong hệ thống.',
                'errors' => ['name' => ['Màu sắc này đã tồn tại trong hệ thống.']],
            ], 422);
        }

        $color = Color::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'hex_code' => $validated['hex_code'],
        ]);

        $code = strtoupper(substr(str_replace('-', '', $color->slug), 0, 3));

        return response()->json([
            'ok' => true,
            'message' => "Đã thêm màu \"{$color->name}\" thành công.",
            'color' => [
                'id' => $color->id,
                'name' => $color->name,
                'slug' => $color->slug,
                'hex_code' => $color->hex_code,
                'code' => $code,
            ],
        ], 201);
    }
}
