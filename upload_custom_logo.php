<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Custom Logo - Dulag CCS</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .upload-area {
            border: 2px dashed #3a5a40;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            margin: 20px 0;
            background: #f8f9fa;
        }
        .upload-area:hover {
            background: #e9ecef;
        }
        .upload-btn {
            background: #3a5a40;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            margin: 10px;
        }
        .upload-btn:hover {
            background: #588157;
        }
        .preview {
            margin: 20px 0;
            text-align: center;
        }
        .preview img {
            max-width: 200px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .requirements {
            background: #e3f2fd;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .requirements h3 {
            color: #1976d2;
            margin-top: 0;
        }
        .requirements ul {
            margin: 10px 0;
        }
        .requirements li {
            margin: 5px 0;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎨 Upload Custom Logo</h1>
        
        <div class="requirements">
            <h3>📋 Logo Requirements</h3>
            <ul>
                <li><strong>Format:</strong> PNG, JPG, or SVG</li>
                <li><strong>Size:</strong> At least 512x512 pixels (square)</li>
                <li><strong>Background:</strong> Transparent or solid color</li>
                <li><strong>Content:</strong> Should include "DULAG" and "CCS" text</li>
                <li><strong>Colors:</strong> Green theme (#3a5a40, #588157) recommended</li>
            </ul>
        </div>

        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['logo'])) {
            $upload_dir = 'assets/images/logos/';
            $file = $_FILES['logo'];
            
            // Check for upload errors
            if ($file['error'] !== UPLOAD_ERR_OK) {
                echo '<div class="error">❌ Upload failed. Please try again.</div>';
            } else {
                // Validate file type
                $allowed_types = ['image/png', 'image/jpeg', 'image/jpg', 'image/svg+xml'];
                if (!in_array($file['type'], $allowed_types)) {
                    echo '<div class="error">❌ Invalid file type. Please upload PNG, JPG, or SVG.</div>';
                } else {
                    // Get file extension
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $new_filename = 'dulag-ccs-custom-logo.' . $extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    // Move uploaded file
                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        echo '<div class="success">✅ Logo uploaded successfully!</div>';
                        echo '<div class="preview">';
                        echo '<h3>Preview:</h3>';
                        echo '<img src="' . $upload_path . '" alt="Custom Logo">';
                        echo '</div>';
                        
                        // Generate different sizes if it's an image
                        if (in_array($file['type'], ['image/png', 'image/jpeg', 'image/jpg']) && extension_loaded('gd')) {
                            echo '<h3>🔄 Generating Different Sizes...</h3>';
                            
                            $sizes = [72, 96, 128, 144, 152, 192, 384, 512];
                            $source_image = null;
                            
                            if ($file['type'] === 'image/png') {
                                $source_image = imagecreatefrompng($upload_path);
                            } else {
                                $source_image = imagecreatefromjpeg($upload_path);
                            }
                            
                            if ($source_image) {
                                $source_width = imagesx($source_image);
                                $source_height = imagesy($source_image);
                                
                                foreach ($sizes as $size) {
                                    $resized = imagecreatetruecolor($size, $size);
                                    imagecopyresampled($resized, $source_image, 0, 0, 0, 0, $size, $size, $source_width, $source_height);
                                    
                                    $resized_filename = $upload_dir . 'dulag-ccs-logo-' . $size . '.png';
                                    imagepng($resized, $resized_filename);
                                    imagedestroy($resized);
                                    
                                    echo '<p>✅ Generated ' . $size . 'x' . $size . ' version</p>';
                                }
                                
                                imagedestroy($source_image);
                                echo '<div class="success">🎉 All logo sizes generated successfully!</div>';
                            }
                        }
                        
                        echo '<p><strong>Next Steps:</strong></p>';
                        echo '<ul>';
                        echo '<li>✅ Your custom logo is now active</li>';
                        echo '<li>📱 Test the PWA installation on your phone</li>';
                        echo '<li>🔄 Clear browser cache to see changes</li>';
                        echo '</ul>';
                        
                    } else {
                        echo '<div class="error">❌ Failed to save logo. Please check file permissions.</div>';
                    }
                }
            }
        }
        ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="upload-area">
                <h3>📁 Choose Your Logo File</h3>
                <p>Drag and drop your logo here, or click to select</p>
                <input type="file" name="logo" id="logo" accept="image/*" required style="display: none;">
                <button type="button" class="upload-btn" onclick="document.getElementById('logo').click()">
                    📁 Select Logo File
                </button>
            </div>
            
            <div id="preview" class="preview" style="display: none;">
                <h3>Preview:</h3>
                <img id="preview-img" src="" alt="Logo Preview">
            </div>
            
            <button type="submit" class="upload-btn" style="background: #28a745;">
                🚀 Upload & Generate Logo
            </button>
        </form>

        <div style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;">
            <h3>💡 Logo Design Tips</h3>
            <ul>
                <li><strong>Keep it simple:</strong> Clean, readable design works best</li>
                <li><strong>Use your brand colors:</strong> Green theme matches your app</li>
                <li><strong>Include text:</strong> "DULAG" and "CCS" should be visible</li>
                <li><strong>Test at small sizes:</strong> Make sure it's readable at 72x72 pixels</li>
                <li><strong>Consider contrast:</strong> Ensure good visibility on different backgrounds</li>
            </ul>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <a href="index.php" class="upload-btn" style="text-decoration: none; display: inline-block;">
                🏠 Back to Home
            </a>
        </div>
    </div>

    <script>
        // Preview uploaded image
        document.getElementById('logo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-img').src = e.target.result;
                    document.getElementById('preview').style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });

        // Drag and drop functionality
        const uploadArea = document.querySelector('.upload-area');
        
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadArea.style.background = '#e9ecef';
        });
        
        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            uploadArea.style.background = '#f8f9fa';
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadArea.style.background = '#f8f9fa';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                document.getElementById('logo').files = files;
                document.getElementById('logo').dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>
</html>
