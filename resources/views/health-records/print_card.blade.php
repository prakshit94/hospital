<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Medical Card</title>
    <style>
        /* Medical card: 150 x 97.5 mm. Print at actual size (100%). */
        @page { margin: 1mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; line-height: 1.05; color: #111; margin: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { padding: 0.2px 1.5px; vertical-align: top; overflow-wrap: break-word; }
        .band { background: #d7e8ef; border: 1.5px solid #333; text-align: center; font-size: 13px; font-weight: bold; padding: 2.25px; }
        .details { margin: 1.5px 0; }
        .photo { border: 1.5px solid #aaa; height: 51px; text-align: center; color: #888; vertical-align: middle; }
        .photo img { max-width: 100%; max-height: 51px; }
        .vision th, .vision td { border: 1.5px solid #333; text-align: center; padding: 0.75px 0.75px; }
        .vision th { font-weight: normal; }
        .tests td { padding: 0.2px 0.75px; }
        .footer { margin-top: 3px; font-size: 13px; }
        .note { text-align: center; font-size: 8.5px; margin-top: 1.5px; }
    </style>
</head>
<body>
@php
    $value = static fn ($value) => ($value === null || $value === '') ? '-' : $value;
    $photo = $employee->photo_data_uri;
    $age = $employee->dob ? (int) $employee->dob->diffInYears($record->examination_date ?? now()) : null;
@endphp
<div class="band">{{ $employee->company?->name ?? 'Medical Examination Card' }}</div>
<table class="details">
    <tr>
        <td style="width:43%"><strong>Name:</strong> {{ $employee->full_name }}</td>
        <td style="width:30%"><strong>Age:</strong> {{ $value($age) }} Years</td>
        <td rowspan="5" style="width:27%"><div class="photo">@if($photo)<img src="{{ $photo }}" alt="Employee photo">@else Photo @endif</div></td>
    </tr>
    <tr><td><strong>Emp. ID:</strong> {{ $employee->employee_id }}</td><td><strong>BG:</strong> {{ $value($employee->blood_group) }}</td></tr>
    <tr><td><strong>Designation:</strong> {{ $value($employee->designation) }}</td><td><strong>DOE:</strong> {{ $record->examination_date?->format('d/m/Y') ?? '-' }}</td></tr>
    <tr><td><strong>Dept:</strong> {{ $value($employee->department) }}</td><td><strong>BMI:</strong> {{ $value($record->bmi) }}</td></tr>
    <tr><td><strong>Ht:</strong> {{ $value($record->height) }} cm &nbsp; <strong>Wt:</strong> {{ $value($record->weight) }} kg</td><td></td></tr>
    <tr><td><strong>Pulse:</strong> {{ $value($record->heart_rate) }} /min</td><td colspan="2"><strong>BP:</strong> {{ $value($record->bp_systolic) }}/{{ $value($record->bp_diastolic) }} mmHg</td></tr>
</table>
<table>
    <tr>
        <td style="width:48%;padding:0 4.5px 0 0">
            <table class="vision">
                <tr><th rowspan="2" style="width:24%;vertical-align:middle">Vision</th><th colspan="2">Distant</th><th colspan="2">Near</th></tr>
                <tr><th>With</th><th>W/o</th><th>With</th><th>W/o</th></tr>
                {{-- Separate corrected readings are not captured by the examination form. --}}
                <tr><th>R. Eye</th><td>&nbsp;</td><td>{{ $value($record->distant_vision_right) }}</td><td>&nbsp;</td><td>{{ $value($record->near_vision_right) }}</td></tr>
                <tr><th>L. Eye</th><td>&nbsp;</td><td>{{ $value($record->distant_vision_left) }}</td><td>&nbsp;</td><td>{{ $value($record->near_vision_left) }}</td></tr>
            </table>
            <table class="tests">
                <tr><td colspan="2"><strong>Specs R / L:</strong> {{ $value($record->right_eye_specs) }} / {{ $value($record->left_eye_specs) }}</td></tr>
                <tr><td colspan="2"><strong>Colour Vision:</strong> {{ $value($record->colour_vision) }}</td></tr>
                <tr><td><strong>ECG:</strong> {{ $value($record->ecg) }}</td><td><strong>X-Ray:</strong> {{ $value($record->xray_chest) }}</td></tr>
                <tr><td><strong>PFT:</strong> {{ $value($record->pft) }}</td><td><strong>Audiometry:</strong> {{ $value($record->audiometry) }}</td></tr>
            </table>
        </td>
        <td style="width:52%;padding:0">
            <table class="tests">
                <tr><td><strong>RBS:</strong> {{ $value($record->rbs) }} mg/dl</td><td><strong>HB:</strong> {{ $value($record->hb) }} g/dl</td></tr>
                <tr><td><strong>SGPT:</strong> {{ $value($record->sgpt) }} U/L</td><td><strong>WBC:</strong> {{ $value($record->wbc_tc) }} /c.mm</td></tr>
                <tr><td><strong>CREAT:</strong> {{ $value($record->s_creatinine) }}</td><td><strong>DC:</strong> {{ $value($record->parasite_dc) }}</td></tr>
                <tr><td><strong>CHOL:</strong> {{ $value($record->s_chol) }} mg/dl</td><td><strong>PLT:</strong> {{ $value($record->platelet) }}</td></tr>
                <tr><td><strong>TG:</strong> {{ $value($record->s_trg) }} mg/dl</td><td><strong>RBC:</strong> {{ $value($record->rbc) }}</td></tr>
                <tr><td><strong>HDL:</strong> {{ $value($record->s_hdl) }} mg/dl</td><td><strong>ESR:</strong> {{ $value($record->esr) }}</td></tr>
                <tr><td><strong>LDL:</strong> {{ $value($record->s_ldl) }} mg/dl</td><td><strong>U/S:</strong> {{ $value($record->urine_sugar) }}</td></tr>
            </table>
        </td>
    </tr>
</table>
<div class="band footer">{{ $record->doctor_name ? 'Dr. '.preg_replace('/^Dr\.?\s*/i', '', $record->doctor_name) : 'Medical Officer' }}{{ $record->doctor_qualification ? ' ('.$record->doctor_qualification.')' : '' }}</div>
<div class="note">Medical examination summary dated {{ $record->examination_date?->format('d/m/Y') ?? '-' }}. Not proof of age or identity.</div>
</body>
</html>
