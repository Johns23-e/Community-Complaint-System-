// PWA Installation and Management
class PWAManager {
    constructor() {
        this.deferredPrompt = null;
        this.isInstalled = false;
        this.init();
    }
    
    init() {
        // Check if already installed
        this.checkInstallation();
        
        // Listen for beforeinstallprompt
        window.addEventListener("beforeinstallprompt", (e) => {
            e.preventDefault();
            this.deferredPrompt = e;
            this.showInstallButton();
        });
        
        // Listen for appinstalled
        window.addEventListener("appinstalled", () => {
            this.isInstalled = true;
            this.hideInstallButton();
            this.showInstallSuccess();
        });
        
        // Register service worker
        this.registerServiceWorker();
    }
    
    checkInstallation() {
        // Check if running as PWA
        if (window.matchMedia("(display-mode: standalone)").matches || 
            window.navigator.standalone === true) {
            this.isInstalled = true;
        }
    }
    
    showInstallButton() {
        if (this.isInstalled) return;
        
        // Create install button
        const installBtn = document.createElement("button");
        installBtn.id = "pwa-install-btn";
        installBtn.innerHTML = "📱 Install App";
        installBtn.className = "pwa-install-button";
        installBtn.onclick = () => this.installApp();
        
        // Add styles
        const style = document.createElement("style");
        style.textContent = `
            .pwa-install-button {
                position: fixed;
                bottom: 20px;
                right: 20px;
                background: #3a5a40;
                color: white;
                border: none;
                padding: 12px 20px;
                border-radius: 25px;
                font-size: 14px;
                font-weight: bold;
                cursor: pointer;
                box-shadow: 0 4px 12px rgba(0,0,0,0.3);
                z-index: 1000;
                transition: all 0.3s ease;
            }
            .pwa-install-button:hover {
                background: #588157;
                transform: translateY(-2px);
                box-shadow: 0 6px 16px rgba(0,0,0,0.4);
            }
            .pwa-install-button:active {
                transform: translateY(0);
            }
        `;
        
        document.head.appendChild(style);
        document.body.appendChild(installBtn);
    }
    
    hideInstallButton() {
        const btn = document.getElementById("pwa-install-btn");
        if (btn) btn.remove();
    }
    
    async installApp() {
        if (!this.deferredPrompt) return;
        
        this.deferredPrompt.prompt();
        const { outcome } = await this.deferredPrompt.userChoice;
        
        if (outcome === "accepted") {
            console.log("PWA installation accepted");
        } else {
            console.log("PWA installation dismissed");
        }
        
        this.deferredPrompt = null;
    }
    
    showInstallSuccess() {
        // Show success message
        const toast = document.createElement("div");
        toast.innerHTML = "🎉 App installed successfully!";
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #4CAF50;
            color: white;
            padding: 12px 24px;
            border-radius: 5px;
            z-index: 1001;
            animation: slideDown 0.3s ease;
        `;
        
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }
    
    async registerServiceWorker() {
        if ("serviceWorker" in navigator) {
            try {
                const registration = await navigator.serviceWorker.register("/sw.js");
                console.log("Service Worker registered:", registration);
                
                // Check for updates
                registration.addEventListener("updatefound", () => {
                    const newWorker = registration.installing;
                    newWorker.addEventListener("statechange", () => {
                        if (newWorker.state === "installed" && navigator.serviceWorker.controller) {
                            this.showUpdateAvailable();
                        }
                    });
                });
                
            } catch (error) {
                console.error("Service Worker registration failed:", error);
            }
        }
    }
    
    showUpdateAvailable() {
        const updateBtn = document.createElement("button");
        updateBtn.innerHTML = "🔄 Update Available";
        updateBtn.onclick = () => {
            window.location.reload();
        };
        updateBtn.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #FF9800;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 5px;
            cursor: pointer;
            z-index: 1000;
        `;
        
        document.body.appendChild(updateBtn);
    }
}

// Initialize PWA Manager
document.addEventListener("DOMContentLoaded", () => {
    new PWAManager();
});
