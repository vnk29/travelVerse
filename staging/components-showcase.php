<?php
// components-showcase.php
// Visual showcase of all design system components
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Design System Showcase | TravelVerse</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background: var(--light); }
        .showcase-section { 
            background: white; 
            margin-bottom: var(--space-xl); 
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }
        .showcase-header { 
            padding: var(--space-lg) var(--space-xl);
            border-bottom: 1px solid #eee;
        }
        .showcase-content {
            padding: var(--space-xl);
        }
        .component-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-lg);
        }
        .color-swatch {
            height: 100px;
            border-radius: var(--radius-lg);
            display: flex;
            align-items: flex-end;
            justify-content: center;
            color: white;
            font-weight: 600;
            padding: var(--space-md);
            box-shadow: var(--shadow-md);
        }
        code { 
            background: #f5f5f5; 
            padding: 2px 6px; 
            border-radius: 3px;
            font-family: var(--font-mono);
            color: var(--primary);
        }
        .demo-box {
            background: var(--light);
            padding: var(--space-lg);
            border-radius: var(--radius-lg);
            border: 1px solid #e0e0e0;
        }
        .nav-pills .nav-link {
            color: var(--muted);
            border-radius: var(--radius-md);
            margin-bottom: var(--space-sm);
        }
        .nav-pills .nav-link.active {
            background: var(--primary);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="p-5" style="max-width: 1200px; margin: 0 auto;">
        <div class="text-center mb-5">
            <h1 class="mb-2">Design System Showcase</h1>
            <p class="lead text-muted">Complete component library and utilities reference</p>
        </div>

        <!-- COLORS SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-palette"></i> Colors
                </h2>
            </div>
            <div class="showcase-content">
                <div class="component-grid">
                    <div class="color-swatch" style="background: var(--primary);">Primary</div>
                    <div class="color-swatch" style="background: var(--secondary);">Secondary</div>
                    <div class="color-swatch" style="background: var(--success);">Success</div>
                    <div class="color-swatch" style="background: var(--danger);">Danger</div>
                    <div class="color-swatch" style="background: var(--warning);">Warning</div>
                    <div class="color-swatch" style="background: var(--info);">Info</div>
                    <div class="color-swatch" style="background: var(--dark); color: white;">Dark</div>
                    <div class="color-swatch" style="background: var(--light); color: var(--dark); border: 1px solid #e0e0e0;">Light</div>
                </div>
            </div>
        </div>

        <!-- BUTTONS SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-play-btn"></i> Buttons
                </h2>
            </div>
            <div class="showcase-content">
                <div class="mb-4">
                    <h5 class="mb-3">Variants</h5>
                    <div class="flex gap-2 flex-wrap">
                        <button class="btn btn-primary">Primary</button>
                        <button class="btn btn-secondary">Secondary</button>
                        <button class="btn btn-outline">Outline</button>
                        <button class="btn btn-danger">Danger</button>
                        <button class="btn btn-success">Success</button>
                    </div>
                </div>

                <div class="mb-4">
                    <h5 class="mb-3">Sizes</h5>
                    <div class="flex gap-2 items-center flex-wrap">
                        <button class="btn btn-sm btn-primary">Small</button>
                        <button class="btn btn-primary">Medium</button>
                        <button class="btn btn-lg btn-primary">Large</button>
                    </div>
                </div>

                <div class="mb-4">
                    <h5 class="mb-3">States</h5>
                    <div class="flex gap-2 flex-wrap">
                        <button class="btn btn-primary">Normal</button>
                        <button class="btn btn-primary" disabled>Disabled</button>
                        <button class="btn btn-block btn-secondary" style="max-width: 200px;">Block (Full Width)</button>
                    </div>
                </div>

                <div>
                    <h5 class="mb-3">With Icons</h5>
                    <div class="flex gap-2 flex-wrap">
                        <button class="btn btn-primary">
                            <i class="bi bi-download"></i> Download
                        </button>
                        <button class="btn btn-secondary">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <button class="btn btn-danger">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARDS SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-columns-gap"></i> Cards
                </h2>
            </div>
            <div class="showcase-content">
                <div class="grid-3 gap-4">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="text-primary mb-2">Standard Card</h4>
                            <p class="text-muted mb-3">This is a standard card component with hover effects.</p>
                            <button class="btn btn-sm btn-primary">Learn More</button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h4 class="text-secondary mb-2">Featured Card</h4>
                            <p class="text-muted mb-3">Cards with different content types and styles.</p>
                            <button class="btn btn-sm btn-secondary">Explore</button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h4 class="text-success mb-2">Success Card</h4>
                            <p class="text-muted mb-3">Show positive states and confirmations.</p>
                            <button class="btn btn-sm btn-success">Confirm</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FORMS SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-file-earmark-text"></i> Forms
                </h2>
            </div>
            <div class="showcase-content">
                <div style="max-width: 600px;">
                    <form>
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" placeholder="you@example.com" value="example@email.com">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" placeholder="Enter password">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Select Option</label>
                            <select class="form-control">
                                <option>Choose an option</option>
                                <option>Option 1</option>
                                <option>Option 2</option>
                                <option>Option 3</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" placeholder="Your message here..." rows="4"></textarea>
                        </div>

                        <div class="form-group">
                            <div class="flex gap-2">
                                <input type="checkbox" id="agree">
                                <label for="agree" class="m-0">I agree to the terms and conditions</label>
                            </div>
                        </div>

                        <div class="flex gap-2">
                            <button type="submit" class="btn btn-primary flex-1">Submit</button>
                            <button type="reset" class="btn btn-outline flex-1">Clear</button>
                        </div>
                    </form>

                    <div class="mt-5 pt-5 border-top">
                        <h5 class="mb-3">Form States</h5>
                        <div class="form-group">
                            <label class="form-label">Valid Input</label>
                            <input type="text" class="form-control is-valid" value="Correct value">
                            <div class="form-text text-success">✓ This looks good!</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Invalid Input</label>
                            <input type="text" class="form-control is-invalid" value="Wrong value">
                            <div class="form-text text-danger">✗ Please correct this field</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TYPOGRAPHY SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-type"></i> Typography
                </h2>
            </div>
            <div class="showcase-content">
                <div class="mb-4">
                    <h1>Heading 1 - 48px Extra Bold</h1>
                    <h2>Heading 2 - 36px Bold</h2>
                    <h3>Heading 3 - 28px Bold</h3>
                    <h4>Heading 4 - 22px Semibold</h4>
                    <h5>Heading 5 - 18px Semibold</h5>
                    <h6>Heading 6 - 16px Semibold</h6>
                </div>

                <div class="mb-4">
                    <p>Regular paragraph with 1.6 line-height for optimal readability.</p>
                    <p class="lead">Lead paragraph - slightly larger and lighter text for important introductions.</p>
                    <p class="small">Small text - 12px size for secondary information.</p>
                    <p class="text-muted">Muted text - for secondary or less important information.</p>
                </div>

                <div>
                    <p><span class="text-bold">Bold text</span> - strong emphasis</p>
                    <p><span class="text-semibold">Semibold text</span> - medium emphasis</p>
                    <p><code>Code snippet</code> - monospace font for code</p>
                </div>
            </div>
        </div>

        <!-- SPACING SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-rulers"></i> Spacing System
                </h2>
            </div>
            <div class="showcase-content">
                <p class="mb-4 text-muted">Based on 8px base unit (1=4px, 2=8px, 3=16px, 4=24px, 5=32px, 6=48px)</p>
                
                <div class="mb-5">
                    <h5 class="mb-3">Margin Examples</h5>
                    <div class="flex gap-3 flex-wrap items-start">
                        <div class="demo-box m-1">m-1 (4px)</div>
                        <div class="demo-box m-2">m-2 (8px)</div>
                        <div class="demo-box m-3">m-3 (16px)</div>
                        <div class="demo-box m-4">m-4 (24px)</div>
                        <div class="demo-box m-5">m-5 (32px)</div>
                    </div>
                </div>

                <div>
                    <h5 class="mb-3">Padding Examples</h5>
                    <div class="flex gap-3 flex-wrap">
                        <div class="demo-box p-1" style="background: var(--primary); color: white;">p-1 (4px)</div>
                        <div class="demo-box p-2" style="background: var(--primary); color: white;">p-2 (8px)</div>
                        <div class="demo-box p-3" style="background: var(--primary); color: white;">p-3 (16px)</div>
                        <div class="demo-box p-4" style="background: var(--primary); color: white;">p-4 (24px)</div>
                        <div class="demo-box p-5" style="background: var(--primary); color: white;">p-5 (32px)</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- GRID SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-grid-3x3-gap"></i> Grid Layouts
                </h2>
            </div>
            <div class="showcase-content">
                <div class="mb-5">
                    <h5 class="mb-3">2 Column Grid (grid-2)</h5>
                    <div class="grid-2 gap-4">
                        <div class="demo-box">Item 1</div>
                        <div class="demo-box">Item 2</div>
                        <div class="demo-box">Item 3</div>
                        <div class="demo-box">Item 4</div>
                    </div>
                </div>

                <div class="mb-5">
                    <h5 class="mb-3">3 Column Grid (grid-3)</h5>
                    <div class="grid-3 gap-4">
                        <div class="demo-box">Item 1</div>
                        <div class="demo-box">Item 2</div>
                        <div class="demo-box">Item 3</div>
                        <div class="demo-box">Item 4</div>
                        <div class="demo-box">Item 5</div>
                        <div class="demo-box">Item 6</div>
                    </div>
                </div>

                <div>
                    <h5 class="mb-3">4 Column Grid (grid-4)</h5>
                    <div class="grid-4 gap-4">
                        <div class="demo-box">Item 1</div>
                        <div class="demo-box">Item 2</div>
                        <div class="demo-box">Item 3</div>
                        <div class="demo-box">Item 4</div>
                        <div class="demo-box">Item 5</div>
                        <div class="demo-box">Item 6</div>
                        <div class="demo-box">Item 7</div>
                        <div class="demo-box">Item 8</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FLEXBOX SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-distribute-horizontal"></i> Flexbox Utilities
                </h2>
            </div>
            <div class="showcase-content">
                <div class="mb-5">
                    <h5 class="mb-3">Flex Container (flex)</h5>
                    <div class="flex gap-2 p-3" style="background: var(--light); border-radius: var(--radius-lg);">
                        <div class="demo-box">Item 1</div>
                        <div class="demo-box">Item 2</div>
                        <div class="demo-box">Item 3</div>
                    </div>
                </div>

                <div class="mb-5">
                    <h5 class="mb-3">Flex Center (flex-center)</h5>
                    <div class="flex-center p-5" style="background: var(--light); border-radius: var(--radius-lg); min-height: 150px;">
                        <div class="text-center">
                            <p class="mb-0">Centered both horizontally and vertically</p>
                        </div>
                    </div>
                </div>

                <div>
                    <h5 class="mb-3">Flex Between (flex-between)</h5>
                    <div class="flex-between p-3" style="background: var(--light); border-radius: var(--radius-lg);">
                        <div class="demo-box">Left</div>
                        <div class="demo-box">Center</div>
                        <div class="demo-box">Right</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SHADOWS SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-cloud-haze2"></i> Shadow System
                </h2>
            </div>
            <div class="showcase-content">
                <div class="grid-3 gap-4">
                    <div class="demo-box shadow-sm">shadow-sm</div>
                    <div class="demo-box shadow-md">shadow-md</div>
                    <div class="demo-box shadow-lg">shadow-lg</div>
                    <div class="demo-box shadow-xl">shadow-xl</div>
                    <div class="demo-box shadow-soft">shadow-soft</div>
                    <div class="demo-box shadow-strong">shadow-strong</div>
                </div>
            </div>
        </div>

        <!-- GRADIENTS SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-rainbow"></i> Gradient Utilities
                </h2>
            </div>
            <div class="showcase-content">
                <div class="grid-2 gap-4">
                    <div class="gradient-primary text-white p-5 rounded text-center">gradient-primary</div>
                    <div class="gradient-secondary text-white p-5 rounded text-center">gradient-secondary</div>
                    <div class="gradient-success text-white p-5 rounded text-center">gradient-success</div>
                    <div class="gradient-danger text-white p-5 rounded text-center">gradient-danger</div>
                    <div class="gradient-vibrant text-white p-5 rounded text-center">gradient-vibrant</div>
                    <div class="gradient-rainbow text-white p-5 rounded text-center">gradient-rainbow</div>
                </div>
            </div>
        </div>

        <!-- TEXT COLORS SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-palette-fill"></i> Text Colors
                </h2>
            </div>
            <div class="showcase-content">
                <div class="grid-4 gap-4">
                    <p class="text-primary">text-primary</p>
                    <p class="text-secondary">text-secondary</p>
                    <p class="text-success">text-success</p>
                    <p class="text-danger">text-danger</p>
                    <p class="text-warning">text-warning</p>
                    <p class="text-info">text-info</p>
                    <p class="text-muted">text-muted</p>
                    <p class="text-dark">text-dark</p>
                </div>
            </div>
        </div>

        <!-- BORDERS SECTION -->
        <div class="showcase-section">
            <div class="showcase-header">
                <h2 class="m-0">
                    <i class="bi bi-square"></i> Border & Radius
                </h2>
            </div>
            <div class="showcase-content">
                <div class="mb-5">
                    <h5 class="mb-3">Border Radius</h5>
                    <div class="grid-5 gap-4">
                        <div class="demo-box rounded-sm">rounded-sm (4px)</div>
                        <div class="demo-box rounded-md">rounded-md (8px)</div>
                        <div class="demo-box rounded-lg">rounded-lg (12px)</div>
                        <div class="demo-box rounded-xl">rounded-xl (16px)</div>
                        <div class="demo-box rounded-full">rounded-full</div>
                    </div>
                </div>

                <div>
                    <h5 class="mb-3">Borders</h5>
                    <div class="grid-3 gap-4">
                        <div class="demo-box border">border (all sides)</div>
                        <div class="demo-box border-top">border-top</div>
                        <div class="demo-box border-primary">border-primary</div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <style>
        .grid-5 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: var(--space-lg);
        }
    </style>
</body>
</html>
