<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Application Requirements</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #333; line-height: 1.35; margin: 0; padding: 12px; }
        .header { text-align: center; border-bottom: 2px solid #1e3a5f; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 16pt; color: #1e3a5f; }
        .header .sub { font-size: 9pt; color: #666; margin-top: 4px; }
        .intro { margin-bottom: 10px; color: #555; }
        .step { margin-bottom: 8px; }
        .step-title { font-size: 13px; font-weight: bold; color: #1e3a5f; margin-bottom: 4px; }
        .section-title { font-size: 11px; font-weight: bold; margin: 4px 0 2px 0; }
        ul { margin: 0 0 4px 0; padding-left: 20px; }
        li { margin-bottom: 2px; }
        .upload-note { color: #666; font-size: 10px; }
        .footer { margin-top: 24px; padding-top: 10px; border-top: 1px solid #ccc; font-size: 8pt; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Application Requirements</h1>
        <div class="sub">NAVTTC Institute Registration – Application Requirements</div>
        <div class="sub">Generated on {{ now()->format('d F Y, H:i') }}</div>
    </div>
    <p class="intro">Below are all 14 steps of the institute registration application and the required documents information for each step. Complete each step in order before submitting your application.</p>

    @foreach($steps as $index => $step)
        <div class="step">
            <div class="step-title">{{ $step['title'] }}</div>
            @isset($step['sections'])
                @foreach($step['sections'] as $section)
                    <div class="section-title">{{ $section['title'] }}</div>
                    <ul>
                        @foreach($section['fields'] as $field)
                            <li>
                                @if(is_array($field))
                                    {{ $field['label'] }}
                                    @if(!empty($field['upload']))
                                        <span class="upload-note"> — {{ $field['upload'] }}</span>
                                    @endif
                                @else
                                    {{ $field }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            @else
                <ul>
                    @foreach($step['fields'] as $field)
                        <li>
                            @if(is_array($field))
                                {{ $field['label'] }}
                                @if(!empty($field['upload']))
                                    <span class="upload-note"> — {{ $field['upload'] }}</span>
                                @endif
                            @else
                                {{ $field }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endisset
        </div>
    @endforeach

    <div class="footer">
        This PDF is generated from the NVQS Institute Registration System – Application Requirements module. For official use only.
    </div>
</body>
</html>
