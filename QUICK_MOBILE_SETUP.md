# 📱 Quick Mobile Setup - 3 Methods

## 🚀 **Method 1: Same WiFi (Easiest)**

### **Your Computer's IP: `10.49.139.21`**

1. **Make sure XAMPP is running** (Apache + MySQL)
2. **On your phone**: Connect to same WiFi
3. **Open browser** and go to: `http://10.49.139.21/CCS`
4. **Install the app** when prompted

---

## 🌐 **Method 2: ngrok Tunnel (Best for PWA)**

### **Step 1: Download ngrok**
- Go to: https://ngrok.com/download
- Download Windows version
- Extract `ngrok.exe` to `C:\xampp\htdocs\CCS\`

### **Step 2: Run ngrok**
```bash
# Open Command Prompt in your CCS folder
cd C:\xampp\htdocs\CCS
ngrok http 80
```

### **Step 3: Use ngrok URL**
- ngrok will show: `https://abc123.ngrok.io`
- Use this URL on your phone
- **Benefits**: HTTPS, works from anywhere, no firewall issues

---

## ⚙️ **Method 3: XAMPP Configuration**

### **Step 1: Configure Apache**
1. Open XAMPP Control Panel
2. Click "Config" next to Apache
3. Select "Apache (httpd.conf)"
4. Find line: `Listen 80`
5. Change to: `Listen 0.0.0.0:80`
6. Save and restart Apache

### **Step 2: Configure Firewall**
1. Open Windows Defender Firewall
2. Click "Allow an app through firewall"
3. Click "Change settings"
4. Find "Apache HTTP Server" and check both boxes
5. If not found, click "Allow another app" and add `C:\xampp\apache\bin\httpd.exe`

---

## 📱 **Testing Your PWA**

### **Installation Steps:**
1. **Open website** on your phone
2. **Look for install prompt** or menu option
3. **Android**: Menu (⋮) → "Add to Home screen"
4. **iOS**: Share button (📤) → "Add to Home Screen"
5. **Tap the app icon** on home screen

### **What to Test:**
- ✅ Website loads properly
- ✅ Install prompt appears
- ✅ App installs successfully
- ✅ App opens in full-screen
- ✅ Works offline (disconnect WiFi and try)

---

## 🔧 **Troubleshooting**

### **❌ "Can't reach this page"**
- Check WiFi connection (same network)
- Check XAMPP is running
- Try ngrok method instead

### **❌ "Install button not showing"**
- Use Chrome (Android) or Safari (iOS)
- Try ngrok URL (HTTPS required)
- Clear browser cache

### **❌ "App not working offline"**
- Check service worker in browser dev tools
- Clear browser cache and reload
- Make sure you're actually offline

---

## 🎯 **Success!**

You'll know it's working when:
- Website loads on your phone
- Install prompt appears
- App installs and opens like a native app
- App works offline
- All features work on mobile

**Happy Testing! 🚀**
