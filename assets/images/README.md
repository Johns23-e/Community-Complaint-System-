# Logo Instructions

## Adding Your Logo

To add a logo to the header, place your logo image file in this directory (`assets/images/`) and name it `DULAG.jpg`.

### Recommended Logo Specifications:
- **Format**: PNG (preferred) or JPG
- **Size**: 100x100 pixels or similar square aspect ratio
- **Background**: Transparent (PNG) or white background
- **File Size**: Under 50KB for fast loading
- **Style**: Should work well on the dark green navbar background

### Supported Logo Formats:
- PNG (recommended)
- JPG/JPEG
- SVG (vector format)
- WebP (modern format)

### Fallback Behavior:
- If no logo image is found, the system will automatically show the 🌿 emoji
- The logo will scale appropriately on different screen sizes
- Mobile devices will show a smaller version of the logo

### Current Logo Structure:
```
assets/images/
└── DULAG.jpg  ← Your logo file is here
```

### Logo Styling:
The logo is styled with:
- **Desktop:** 50x50px circular
- **Tablet:** 42x42px circular  
- **Mobile:** 36x36px circular
- **Shape:** Perfect circle with subtle white border
- **Object-fit:** cover (fills the circle completely)
- **Fallback:** Automatic emoji if image fails to load

### Testing Your Logo:
1. Place your logo file as `DULAG.jpg` in this directory
2. Refresh the website
3. Check that it displays correctly on desktop and mobile
4. Verify the fallback works by temporarily renaming the file

### Logo Ideas for Dulag CCS:
- Municipal seal of Dulag
- Bamboo-themed design (matching the site theme)
- Community/people icon
- Government building silhouette
- Local landmark or symbol
