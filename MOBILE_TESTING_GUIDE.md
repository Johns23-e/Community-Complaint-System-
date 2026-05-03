# 📱 Mobile Testing Guide - Dulag CCS PWA

## 🚀 **Quick Setup (5 minutes)**

### **Step 1: Make Sure XAMPP is Running**
- ✅ Start XAMPP Control Panel
- ✅ Start **Apache** service
- ✅ Start **MySQL** service

### **Step 2: Access from Your Phone**

#### **Option A: Same WiFi Network (Recommended)**
1. **Connect your phone to the same WiFi** as your computer
2. **Open your phone's browser** (Chrome, Safari, etc.)
3. **Type this URL**: `http://10.49.139.21/CCS`
4. **Press Enter** and your app should load!

Suggested change:

- 3. **Type this URL**: `http://10.49.139.21/CCS`
+ 3. **Type this URL**: `http://[YOUR-COMPUTER-IP]/CCS`  
+    - Replace `[YOUR-COMPUTER-IP]` with your computer's local IP address  
+    - **How to find your IP (Windows):**  
+ 	 - Press `Windows + R`, type `cmd`, and press Enter  
+ 	 - Type `ipconfig` and press Enter  
+ 	 - Look for the "IPv4 Address" under your active network adapter  
+    - Example: `http://192.168.1.5/CCS`




#### **Option B: Using Your Computer's Name**
1. **Type this URL**: `http://[YOUR-COMPUTER-NAME]/CCS`
2. Replace `[YOUR-COMPUTER-NAME]` with your actual computer name
- 2. Replace `[YOUR-COMPUTER-NAME]` with your actual computer name
+ 2. Replace `[YOUR-COMPUTER-NAME]` with your actual computer name  
+    - **How to find your computer name (Windows):**  
+ 	 - Press `Windows + R`, type `cmd`, and press Enter  
+ 	 - Type `hostname` and press Enter  
+ 	 - Use the name shown in the command prompt  
+    - ⚠️ *Note: This method may not work if network discovery is disabled or your phone cannot resolve the computer name. If you have issues, use the IP address method above.*
---

## 📱 **Testing PWA Installation**

### **On Android (Chrome/Edge):**
1. **Open the website** in Chrome browser
2. **Look for the install prompt** or tap menu (⋮)
3. **Select "Add to Home screen"** or "Install app"
4. **Tap "Add"** to install
5. **Find the app icon** on your home screen
6. **Tap the icon** to open as a full-screen app

### **On iOS (Safari):**
1. **Open the website** in Safari browser
2. **Tap the share button** (📤) at the bottom
3. **Scroll down** and tap "Add to Home Screen"
4. **Tap "Add"** to install
5. **Find the app icon** on your home screen
6. **Tap the icon** to open as a full-screen app

---

## 🧪 **What to Test**

### **✅ Basic Functionality:**
- [ ] Website loads properly
- [ ] All pages work (Home, Complaint Form, Announcements)
- [ ] Forms can be submitted
- [ ] Images and files load correctly

### **✅ PWA Features:**
- [ ] Install prompt appears
- [ ] App installs successfully
- [ ] App opens in full-screen mode
- [ ] App icon appears on home screen
- [ ] Offline functionality works (try disconnecting WiFi)

### **✅ Mobile-Specific Features:**
- [ ] Touch interactions work smoothly
- [ ] Forms are easy to fill on mobile
- [ ] Map functionality works on mobile
- [ ] File uploads work from mobile camera

---

## 🔧 **Troubleshooting**

### **❌ Can't Access from Phone:**
1. **Check WiFi**: Make sure both devices are on same network
2. **Check Firewall**: Windows Firewall might be blocking connections
3. **Try Different Browser**: Some browsers block local connections
4. **Check XAMPP**: Make sure Apache is running

### **❌ Install Prompt Not Showing:**
1. **Use HTTPS**: Some browsers require HTTPS for PWA installation
2. **Check Browser**: Use Chrome (Android) or Safari (iOS)
3. **Clear Cache**: Clear browser cache and try again
4. **Check Manifest**: Make sure manifest.json is accessible

### **❌ App Not Working Offline:**
1. **Check Service Worker**: Open browser dev tools and check console
2. **Clear Cache**: Clear browser cache and reload
3. **Check Network**: Make sure you're actually offline

---

## 🌐 **Alternative: Deploy Online (Advanced)**

If local testing doesn't work, you can deploy online:

### **Free Hosting Options:**
1. **000webhost.com** - Free PHP hosting
2. **InfinityFree.net** - Free PHP + MySQL hosting
3. **Heroku** - Free tier available
4. **Vercel** - Free static hosting

### **Quick Deploy Steps:**
1. **Upload files** to hosting service
2. **Create database** and import your SQL file
3. **Update database connection** in config files
4. **Access via your domain** (e.g., `https://yoursite.com`)

---

## 📞 **Need Help?**

### **Common Issues:**
- **"This site can't be reached"** → Check IP address and WiFi connection
- **"Install button not showing"** → Use Chrome/Safari and check HTTPS
- **"App not working offline"** → Check service worker registration

### **Quick Fixes:**
1. **Restart XAMPP** services
2. **Clear browser cache** on phone
3. **Try different browser** on phone
4. **Check computer firewall** settings

---

## 🎯 **Success Indicators**

You'll know it's working when:
- ✅ Website loads on your phone
- ✅ Install prompt appears
- ✅ App installs and opens in full-screen
- ✅ App works offline
- ✅ All features function properly on mobile

**Happy Testing! 🚀**
