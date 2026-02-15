@extends('layouts.admin')

@section('title', 'Create Category')
@section('page-title', 'Create Category')

@section('styles')
<style>
/* ================================
   MODERN PREMIUM ADMIN UI
================================ */

.create-category-container {
    background: linear-gradient(180deg,#f4f7fb,#eef2f7);
    min-height: 100vh;
    padding: 2rem 1rem;
}

/* Main Card */
.form-wizard {
    max-width: 1100px;
    margin: auto;
    background: var(--card-bg);
    border-radius: 16px;
    box-shadow:
        0 20px 40px rgba(0,0,0,0.08),
        0 0 0 1px rgba(0,0,0,0.04);
    overflow: hidden;
}

/* Header */
.wizard-header {
    position: relative;
    padding: 2rem;
    background: linear-gradient(135deg,#4facfe,#00f2fe);
    color: white;
}

.wizard-header::after {
    content:'';
    position:absolute;
    inset:0;
    background: radial-gradient(circle at top right,rgba(255,255,255,0.25),transparent 60%);
}

.wizard-title {
    font-size: 2rem;
    font-weight: 900;
    position: relative;
    z-index: 2;
}

.wizard-subtitle {
    opacity: 0.95;
    position: relative;
    z-index: 2;
}

/* Sections */
.form-sections {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    padding: 1.5rem;
}

.form-section {
    background: var(--card-bg);
    border-radius: 14px;
    padding: 1.5rem;
    box-shadow:
        0 10px 25px rgba(0,0,0,0.06);
    transition: transform .25s ease, box-shadow .25s ease;
    position: relative;
}

.form-section:hover {
    transform: translateY(-3px);
    box-shadow:
        0 18px 40px rgba(0,0,0,0.10);
}

/* Accent bar */
.form-section::before {
    content:'';
    position:absolute;
    top:0;
    left:0;
    right:0;
    height:5px;
    border-radius:14px 14px 0 0;
    background: linear-gradient(90deg,#4facfe,#00f2fe);
}

/* Section title */
.section-title {
    font-size: 1.1rem;
    font-weight: 800;
    margin-bottom: 1.3rem;
    display:flex;
    align-items:center;
    gap:.6rem;
}

/* Inputs */
.form-control {
    border-radius: 10px;
    padding: .85rem 1rem;
    font-weight: 600;
    border: 1.8px solid var(--border-color);
    background: var(--bg-secondary);
    transition: all .2s ease;
}

.form-control:focus {
    border-color:#4facfe;
    box-shadow:
        0 0 0 4px rgba(79,172,254,.25),
        inset 0 1px 2px rgba(0,0,0,.08);
    background:white;
}

/* Color picker */
.color-input-group {
    display:flex;
    align-items:center;
    gap:1rem;
    padding:1rem;
    border-radius:12px;
    background: linear-gradient(180deg,#f9fbff,#f2f6fb);
    border:1.6px solid var(--border-color);
}

/* Buttons */
.btn {
    border-radius: 10px;
    font-weight: 800;
    padding: .8rem 1.4rem;
    transition: all .25s ease;
}

.btn-primary {
    background: linear-gradient(135deg,#4facfe,#00f2fe);
    box-shadow: 0 12px 25px rgba(79,172,254,.35);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 18px 40px rgba(79,172,254,.45);
}

.btn-secondary {
    border:1.8px solid var(--border-color);
}

/* Responsive */
@media(max-width:900px){
    .form-sections{
        grid-template-columns:1fr;
    }
}


</style>

@endsection

@section('content')
<div class="create-category-container">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="form-wizard">
                    <!-- Progress Indicator -->
                    <div class="progress-indicator">
                        <div class="progress-bar"></div>
                    </div>

                    <!-- Wizard Header -->
                    <div class="wizard-header">
                        <div class="wizard-icon">🏷️</div>
                        <h1 class="wizard-title">Create New Category</h1>
                        <p class="wizard-subtitle">Build your product catalog with organized categories</p>
                    </div>

                    <form action="{{ route('admin.categories.store') }}" method="POST" id="categoryForm">
                        @csrf

                        <!-- Form Sections -->
                        <div class="form-sections">
                            <!-- Basic Information Section -->
                            <div class="form-section">
                                <div class="section-title">
                                    <div class="section-icon">
                                        <i class="fas fa-info-circle"></i>
                                    </div>
                                    Essential Details
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="brand_id">
                                        Parent Brand <span class="required-indicator">*</span>
                                    </label>
                                    {{-- Debug: {{ $selectedBrand ? 'Has selected brand: ' . $selectedBrand->name : 'No selected brand' }} --}}
                                    @if($selectedBrand)
                                        <select name="brand_id" id="brand_id" class="form-control @error('brand_id') is-invalid @enderror" required disabled>
                                            <option value="{{ $selectedBrand->id }}" selected>
                                                {{ $selectedBrand->name }} (Selected Brand)
                                            </option>
                                        </select>
                                        <input type="hidden" name="brand_id" value="{{ $selectedBrand->id }}">
                                        <div class="form-help">🔒 Category will be created under your selected brand: <strong>{{ $selectedBrand->name }}</strong></div>
                                    @else
                                        <div class="alert alert-warning">
                                            <strong>⚠️ No Brand Selected:</strong> You haven't selected a brand yet. Please log out and log back in to select a brand first.
                                        </div>
                                        <select name="brand_id" id="brand_id" class="form-control @error('brand_id') is-invalid @enderror" required disabled>
                                            <option value="">🏢 No Brand Available - Please Select Brand First</option>
                                        </select>
                                        <div class="form-help">❌ You must select a brand during login before creating categories</div>
                                    @endif
                                    @error('brand_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="name">
                                        Category Name <span class="required-indicator">*</span>
                                    </label>
                                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                                           value="{{ old('name') }}" required placeholder="Enter a unique category name...">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-help">✨ A descriptive and memorable name for this category</div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="description">Optional Description</label>
                                    <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror"
                                              rows="4" placeholder="Describe what this category contains and its purpose...">{{ old('description') }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-help">📝 Help others understand what products belong in this category</div>
                                </div>
                            </div>

                            <!-- Display & Settings Section -->
                            <div class="form-section">
                                <div class="section-title">
                                    <div class="section-icon">
                                        <i class="fas fa-palette"></i>
                                    </div>
                                    Visual & Settings
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="color">Brand Color</label>
                                    <div class="color-input-group">
                                        <input type="color" name="color" id="color" class="form-control @error('color') is-invalid @enderror"
                                               value="{{ old('color', '#4facfe') }}" style="width: 100px; height: 60px; border-radius: 15px;">
                                        <div class="color-preview" id="colorPreview" style="background-color: {{ old('color', '#4facfe') }};"></div>
                                        <div>
                                            <strong>Color Preview</strong><br>
                                            <small>Used for visual identification</small>
                                        </div>
                                    </div>
                                    @error('color')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-help">🎨 Choose a color that represents this category</div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="icon">Icon Class</label>
                                    <input type="text" name="icon" id="icon" class="form-control @error('icon') is-invalid @enderror"
                                           value="{{ old('icon', 'fas fa-tag') }}" placeholder="fas fa-tag">
                                    @error('icon')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-help">🎯 Font Awesome icon class (e.g., fas fa-tag, fas fa-layer-group)</div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="sort_order">Display Order</label>
                                    <input type="number" name="sort_order" id="sort_order" class="form-control @error('sort_order') is-invalid @enderror"
                                           value="{{ old('sort_order', 0) }}" min="0" placeholder="0">
                                    @error('sort_order')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-help">📊 Lower numbers appear first in lists (0 = first)</div>
                                </div>

                                <div class="form-group">
                                    <div class="form-check">
                                        <input type="checkbox" name="is_active" id="is_active" class="form-check-input"
                                               value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_active">
                                            🟢 Active Category
                                        </label>
                                    </div>
                                    <div class="form-help">⚡ Inactive categories won't be visible in the system</div>
                                    @error('is_active')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Wizard Actions -->
                        <div class="wizard-actions">
                            <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Categories
                            </a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-magic"></i> Create Category
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Color preview update with animation
    $('#color').on('change input', function() {
        const color = $(this).val();
        $('#colorPreview').css({
            'background-color': color,
            'transform': 'scale(1.1)',
            'transition': 'all 0.3s ease'
        });
        
        setTimeout(() => {
            $('#colorPreview').css('transform', 'scale(1)');
        }, 300);
    });

    // Form validation with enhanced feedback
    $('.form-control').on('blur', function() {
        if ($(this).val() && $(this).hasClass('is-invalid')) {
            $(this).removeClass('is-invalid');
            $(this).next('.invalid-feedback').fadeOut();
        }
    });

    // Real-time validation
    $('#name').on('input', function() {
        const value = $(this).val();
        if (value.length > 0 && value.length < 3) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    // Enhanced form submission
    $('#categoryForm').on('submit', function(e) {
        const submitBtn = $('#submitBtn');
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Creating...');
        submitBtn.prop('disabled', true);
        
        // Add loading animation to form
        $('.form-wizard').css({
            'opacity': '0.8',
            'pointer-events': 'none'
        });
    });

    // Smooth scroll to error fields
    if ($('.is-invalid').length > 0) {
        $('html, body').animate({
            scrollTop: $('.is-invalid').first().offset().top - 100
        }, 500);
    }

    // Add floating labels effect
    $('.form-control').on('focus', function() {
        $(this).parent().addClass('focused');
    }).on('blur', function() {
        if (!$(this).val()) {
            $(this).parent().removeClass('focused');
        }
    });
});
</script>
@endsection