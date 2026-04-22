@props(['entityKey', 'entityLabel' => null])

@php
    $entityLabel = $entityLabel ?? ucwords(str_replace('-', ' ', $entityKey));
    $templateRoute = route('admin.import.template', ['entity' => $entityKey]);
    $importRoute = route('admin.import.process', ['entity' => $entityKey]);
@endphp

<div class="import-action-panel">
    <button type="button" class="btn btn-secondary import-action-trigger" aria-haspopup="true" aria-expanded="false">
        Action
    </button>
    <div class="import-action-dropdown" aria-label="Import actions for {{ $entityLabel }}">
        <a href="{{ $templateRoute }}" class="import-action-item" target="_blank" rel="noopener">
            Download {{ $entityLabel }} Template
        </a>
        <form action="{{ $importRoute }}" method="POST" enctype="multipart/form-data" class="import-action-form">
            @csrf
            <label class="import-action-upload">
                <span>Import CSV</span>
                <input type="file" name="file" accept=".csv,.txt" required onchange="if (this.files.length) this.form.submit()">
            </label>
            <small class="import-action-hint">Upload CSV only (save Excel as CSV).</small>
        </form>
    </div>
</div>

@once
    @push('styles')
        <style>
            .import-action-panel {
                position: relative;
                display: inline-flex;
                align-items: center;
                font-size: 0;
                margin-left: 10px;
            }

            .import-action-trigger {
                border-radius: 8px;
                border: 1px solid #667eea;
                background: linear-gradient(135deg,#667eea,#764ba2);
                color: #f0eeee;
                padding: 8px 16px;
                font-weight: 600;
                cursor: pointer;
                font-size: 14px;
            }

            .import-action-dropdown {
                position: absolute;
                top: calc(100% + 8px);
                right: 0;
                min-width: 260px;
                background: #fff;
                border-radius: 12px;
                padding: 12px;
                box-shadow: 0 10px 35px rgba(15,23,42,0.2);
                display: none;
                flex-direction: column;
                gap: 10px;
                z-index: 999;
            }

            .import-action-panel:hover .import-action-dropdown,
            .import-action-panel:focus-within .import-action-dropdown {
                display: flex;
            }

            .import-action-item {
                padding: 10px 14px;
                border-radius: 8px;
                background: #f7fafc;
                border: 1px dashed #cbd5f5;
                color: #1a202c;
                text-decoration: none;
                text-align: center;
                font-weight: 600;
            }

            .import-action-form {
                display: flex;
                flex-direction: column;
                gap: 6px;
            }

            .import-action-upload {
                position: relative;
                padding: 10px 14px;
                border-radius: 8px;
                background: #edf2ff;
                border: 1px solid #dfe4ff;
                color: #2d3748;
                font-weight: 600;
                text-align: center;
                cursor: pointer;
            }

            .import-action-upload input[type="file"] {
                position: absolute;
                inset: 0;
                opacity: 0;
                width: 100%;
                height: 100%;
                cursor: pointer;
            }

            .import-action-hint {
                font-size: 11px;
                color: #4a5568;
            }

            @media (max-width: 768px) {
                .import-action-panel {
                    width: 100%;
                    justify-content: flex-end;
                }

                .import-action-dropdown {
                    right: auto;
                    left: 0;
                    width: 100%;
                }
            }
        </style>
    @endpush
@endonce
