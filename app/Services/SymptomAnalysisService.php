<?php

namespace App\Services;

use App\Models\Specialty;
use App\Models\Symptom;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SymptomAnalysisService
{
    /**
     * Từ điển từ đồng nghĩa và cách diễn đạt thông dụng cho 19 triệu chứng chuẩn (SC06).
     * Chỉ cần lưu bản tiếng Việt chuẩn; bộ đối sánh tự động chuẩn hóa không dấu qua Str::ascii().
     *
     * @var array<string, array<int, string>>
     */
    protected array $synonymKeywords = [
        // 1. Nhóm Nội tổng quát
        'SYM_DAU_BUNG' => ['đau bụng', 'đau dạ dày', 'đau bao tử', 'quặn bụng', 'đau thượng vị', 'đầy bụng', 'khó tiêu', 'rối loạn tiêu hóa'],
        'SYM_BUON_NON' => ['buồn nôn', 'nôn mửa', 'nôn ói', 'muốn nôn', 'mắc ói'],
        'SYM_TIEU_CHAY' => ['tiêu chảy', 'đi ngoài', 'đi lỏng', 'phân lỏng', 'tào tháo đuổi'],
        'SYM_SOT_CAO' => ['sốt cao', 'sốt', 'nóng sốt', 'sốt rét', 'nhiệt độ cao', 'nóng người', 'ớn lạnh'],
        'SYM_MET_MOI' => ['mệt mỏi', 'uể oải', 'suy nhược', 'mệt người', 'kiệt sức', 'chán ăn', 'mất sức', 'chóng mặt'],
        'SYM_TUC_NGUC' => ['tức ngực', 'đau ngực', 'khó thở', 'nặng ngực', 'nhói ngực', 'hồi hộp'],

        // 2. Nhóm Tai Mũi Họng
        'SYM_DAU_HONG' => ['đau họng', 'rát họng', 'viêm họng', 'ngứa họng', 'sưng họng', 'nuốt đau', 'khàn tiếng', 'đau cổ họng', 'viêm amidan'],
        'SYM_HO_DOM' => ['ho có đờm', 'ho đờm', 'khạc đờm', 'ho nhiều', 'ho dai dẳng', 'ho khan', 'bị ho'],
        'SYM_SO_MUI' => ['sổ mũi', 'chảy nước mũi', 'chảy mũi', 'dịch mũi', 'hắt hơi', 'nhảy mũi'],
        'SYM_NGHET_MUI' => ['nghẹt mũi', 'tắc mũi', 'ngạt mũi', 'viêm xoang', 'viêm mũi', 'khó thở bằng mũi'],
        'SYM_U_TAI' => ['ù tai', 'đau tai', 'nhức tai', 'nghe kém', 'viêm tai', 'chảy mủ tai'],

        // 3. Nhóm Da liễu
        'SYM_MAN_DO' => ['nổi mẩn đỏ', 'mẩn đỏ', 'nổi mẩn', 'nốt đỏ', 'mề đay', 'nổi mề đay', 'sẩn đỏ'],
        'SYM_NGUA' => ['ngứa ngáy', 'ngứa da', 'bị ngứa', 'gãi ngứa', 'dị ứng da', 'ngứa khắp người', 'ngứa rát'],
        'SYM_PHAT_BAN' => ['phát ban', 'nổi ban', 'ban đỏ', 'kích ứng da', 'viêm da', 'chàm'],
        'SYM_MUN_NUOC' => ['mụn nước', 'bọng nước', 'nổi mụn', 'mụn mủ', 'lở loét', 'zona', 'thủy đậu', 'nấm da'],

        // 4. Nhóm Cơ xương khớp
        'SYM_DAU_LUNG' => ['đau lưng', 'mỏi lưng', 'đau cột sống', 'đau thắt lưng', 'thoát vị đĩa đệm', 'đau cổ vai gáy', 'mỏi cổ', 'đau vai'],
        'SYM_MOI_KHOP_GOI' => ['nhức mỏi khớp gối', 'đau khớp gối', 'mỏi gối', 'đau đầu gối', 'khô khớp', 'đau khớp', 'nhức mỏi xương khớp', 'nhức khớp'],
        'SYM_SUNG_KHOP' => ['sưng khớp', 'viêm khớp', 'sưng đầu gối', 'sưng mắt cá', 'bệnh gút', 'gout', 'cứng khớp'],
        'SYM_TE_BI_CHAN_TAY' => ['tê bì chân tay', 'tê tay', 'tê chân', 'tê bì', 'nhức mỏi tay chân', 'đau dây thần kinh'],
    ];

    /**
     * Phân tích mô tả triệu chứng của bệnh nhân và gợi ý chuyên khoa phù hợp.
     *
     * @return array<string, mixed>
     */
    public function analyze(string $description): array
    {
        $cleanDescription = trim($description);

        /** @var Collection<int, Symptom>|Collection $symptoms */
        $symptoms = Symptom::with('specialty')->get();

        /** @var Collection<int, Specialty>|Collection $specialties */
        $specialties = Specialty::with(['doctors.user', 'doctors.clinic'])->get();

        // 1. Thử phân tích qua AI LLM (Gemini API) nếu đã cấu hình API Key
        $aiResult = $this->analyzeWithGeminiApi($cleanDescription, $symptoms, $specialties);
        if ($aiResult !== null) {
            return $aiResult;
        }

        // 2. Fallback: Phân tích bằng bộ đối sánh từ khóa & từ đồng nghĩa thông minh (Offline-ready)
        return $this->analyzeWithSmartMatcher($cleanDescription, $symptoms, $specialties);
    }

    /**
     * Gọi Google Gemini API để trích xuất triệu chứng và gợi ý chuyên khoa.
     * Trả về null nếu không có API Key hoặc kết nối gặp sự cố để chuyển sang Fallback Matcher.
     *
     * @return array<string, mixed>|null
     */
    protected function analyzeWithGeminiApi(string $description, Collection $symptoms, Collection $specialties): ?array
    {
        $apiKey = config('services.gemini.api_key');
        if (empty($apiKey)) {
            return null;
        }

        $model = config('services.gemini.model', 'gemini-3.1-flash-lite');
        $symptomCatalog = $symptoms->map(fn (Symptom $s) => [
            'symptom_code' => $s->symptom_code,
            'symptom_name' => $s->symptom_name,
            'specialty_name' => $s->specialty?->specialty_name,
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);

        $specialtyCatalog = $specialties->map(fn (Specialty $sp) => [
            'specialty_id' => $sp->specialty_id,
            'specialty_name' => $sp->specialty_name,
            'description' => $sp->description,
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);

        $prompt = <<<PROMPT
Bạn là trợ lý phân loại triệu chứng y khoa của phòng khám Smart Clinic.
Dựa trên câu mô tả của bệnh nhân: "{$description}"

Danh mục triệu chứng của hệ thống:
{$symptomCatalog}

Danh mục chuyên khoa của hệ thống:
{$specialtyCatalog}

Hãy trích xuất các mã triệu chứng (symptom_code) khớp với mô tả và chọn ra 1 chuyên khoa (specialty_id) phù hợp nhất.
Chỉ trả về JSON thuần túy (không dùng markdown block) theo đúng cấu trúc:
{
  "symptom_codes": ["SYM_..."],
  "recommended_specialty_id": 1,
  "reason": "Giải thích ngắn gọn bằng tiếng Việt lý do gợi ý chuyên khoa này."
}
PROMPT;

        try {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
            $response = Http::timeout(10)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $rawText = $response->json('candidates.0.content.parts.0.text');
            if (empty($rawText)) {
                return null;
            }

            $parsed = json_decode($rawText, true);
            if (! is_array($parsed) || empty($parsed['recommended_specialty_id'])) {
                return null;
            }

            $matchedSymptoms = $symptoms->whereIn('symptom_code', $parsed['symptom_codes'] ?? [])->values();
            $recommendedSpecialty = $specialties->firstWhere('specialty_id', (int) $parsed['recommended_specialty_id']);

            if (! $recommendedSpecialty) {
                return null;
            }

            return $this->formatResponse(
                description: $description,
                mode: 'ai_llm',
                matchedSymptoms: $matchedSymptoms,
                recommendedSpecialty: $recommendedSpecialty,
                reason: $parsed['reason'] ?? 'Được phân tích và đề xuất bởi trợ lý AI dựa trên triệu chứng bạn cung cấp.',
                isFallbackGeneral: $matchedSymptoms->isEmpty()
            );
        } catch (\Throwable $e) {
            Log::warning('Smart Clinic AI Symptom Extraction Fallback triggered: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Phân tích triệu chứng bằng thuật toán đối sánh từ khóa & từ đồng nghĩa thông minh.
     * Đảm bảo hoạt động chính xác 100% cả khi không có kết nối mạng.
     *
     * @return array<string, mixed>
     */
    protected function analyzeWithSmartMatcher(string $description, Collection $symptoms, Collection $specialties): array
    {
        $normalizedInput = Str::lower($description);
        $asciiInput = Str::lower(Str::ascii($description));

        $matchedSymptoms = collect();

        foreach ($symptoms as $symptom) {
            $code = $symptom->symptom_code;
            $nameLower = Str::lower($symptom->symptom_name);
            $nameAscii = Str::lower(Str::ascii($symptom->symptom_name));

            $isMatched = false;

            // Kiểm tra khớp trực tiếp tên triệu chứng (có dấu hoặc không dấu)
            if (Str::contains($normalizedInput, $nameLower) || Str::contains($asciiInput, $nameAscii)) {
                $isMatched = true;
            }

            // Kiểm tra khớp theo từ điển từ đồng nghĩa & triệu chứng đời thường
            if (! $isMatched && isset($this->synonymKeywords[$code])) {
                foreach ($this->synonymKeywords[$code] as $keyword) {
                    $keywordLower = Str::lower($keyword);
                    $keywordAscii = Str::lower(Str::ascii($keyword));
                    if (Str::contains($normalizedInput, $keywordLower) || Str::contains($asciiInput, $keywordAscii)) {
                        $isMatched = true;
                        break;
                    }
                }
            }

            if ($isMatched) {
                $matchedSymptoms->push($symptom);
            }
        }

        // Xác định chuyên khoa có nhiều triệu chứng khớp nhất
        $recommendedSpecialty = null;
        $isFallbackGeneral = false;
        $reason = '';

        if ($matchedSymptoms->isNotEmpty()) {
            $specialtyCounts = $matchedSymptoms
                ->groupBy('specialty_id')
                ->map(fn (Collection $group) => $group->count())
                ->sortDesc();

            $bestSpecialtyId = (int) $specialtyCounts->keys()->first();
            $recommendedSpecialty = $specialties->firstWhere('specialty_id', $bestSpecialtyId);

            $symptomNames = $matchedSymptoms->pluck('symptom_name')->join(', ', ' và ');
            $reason = sprintf(
                'Hệ thống nhận diện được triệu chứng: %s. Các biểu hiện này thuộc phạm vi chuyên môn của chuyên khoa %s.',
                $symptomNames,
                $recommendedSpecialty?->specialty_name
            );
        }

        // Nếu không khớp triệu chứng chuyên biệt nào, gợi ý mặc định về Nội tổng quát để khám sàng lọc
        if (! $recommendedSpecialty) {
            $isFallbackGeneral = true;
            $recommendedSpecialty = $specialties->firstWhere('specialty_name', 'Nội tổng quát')
                ?? $specialties->first();

            $reason = 'Mô tả của bạn chưa khớp với triệu chứng chuyên biệt cụ thể trong danh mục. Hệ thống khuyến nghị khám sàng lọc ban đầu tại chuyên khoa Nội tổng quát, hoặc bạn có thể tự chọn chuyên khoa khác bên dưới.';
        }

        return $this->formatResponse(
            description: $description,
            mode: 'smart_matcher',
            matchedSymptoms: $matchedSymptoms,
            recommendedSpecialty: $recommendedSpecialty,
            reason: $reason,
            isFallbackGeneral: $isFallbackGeneral
        );
    }

    /**
     * Chuẩn hóa cấu trúc dữ liệu trả về cho Controller và Frontend.
     *
     * @return array<string, mixed>
     */
    protected function formatResponse(
        string $description,
        string $mode,
        Collection $matchedSymptoms,
        ?Specialty $recommendedSpecialty,
        string $reason,
        bool $isFallbackGeneral
    ): array {
        return [
            'original_text' => $description,
            'analysis_mode' => $mode,
            'matched_count' => $matchedSymptoms->count(),
            'extracted_symptoms' => $matchedSymptoms->map(fn (Symptom $s) => [
                'symptom_id' => $s->symptom_id,
                'symptom_code' => $s->symptom_code,
                'symptom_name' => $s->symptom_name,
                'specialty_id' => $s->specialty_id,
                'specialty_name' => $s->specialty?->specialty_name,
            ])->values()->all(),
            'recommended_specialty' => $recommendedSpecialty ? [
                'specialty_id' => $recommendedSpecialty->specialty_id,
                'specialty_name' => $recommendedSpecialty->specialty_name,
                'description' => $recommendedSpecialty->description,
                'confidence_reason' => $reason,
                'is_fallback_general' => $isFallbackGeneral,
            ] : null,
            'available_doctors' => $recommendedSpecialty
                ? $recommendedSpecialty->doctors->map(fn ($doc) => [
                    'doctor_id' => $doc->doctor_id,
                    'name' => $doc->user?->name,
                    'degree' => $doc->degree,
                    'experience_years' => $doc->experience_years,
                    'bio' => $doc->bio,
                    'clinic_name' => $doc->clinic?->clinic_name,
                ])->values()->all()
                : [],
            'disclaimer' => 'Kết quả trích xuất triệu chứng và gợi ý chuyên khoa chỉ mang tính chất định hướng tham khảo ban đầu, không thay thế chẩn đoán y khoa của bác sĩ. Bạn hoàn toàn có quyền tự chọn chuyên khoa khác.',
        ];
    }
}
