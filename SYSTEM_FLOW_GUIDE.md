# Community Complaint System - Complete System Flow

## 🎯 **System Overview**

The Community Complaint System (CCS) is a digital platform that allows citizens of Dulag, Leyte to report community issues and enables municipal government to efficiently manage and resolve these complaints.

---

## 📋 **System Flow - Step by Step**

### **PHASE 1: CITIZEN COMPLAINT SUBMISSION**

#### **Step 1: Citizen Access**
1. **Citizen visits the website** (`index.php`)
2. **Views homepage** with system information and quick access buttons
3. **Clicks "File a Complaint"** button

#### **Step 2: Complaint Form Process**
1. **Quick Template Selection** (Optional)
   - Citizen can choose from pre-filled templates:
     - 🗑️ Waste Collection Issue
     - 🛣️ Road/Street Problem  
     - 💧 Water Supply Issue
     - ⚠️ Safety Concern
     - 🔊 Noise Complaint
     - 📝 Custom Complaint

2. **Personal Information Section**
   - Full Name (Required)
   - Phone Number (Required)
   - Email Address (Optional)
   - Address (Optional)

3. **Complaint Details Section**
   - Select Category from dropdown:
     - 🗑️ Waste Management
     - 🛣️ Road & Infrastructure
     - 💧 Water Supply
     - ⚡ Electricity
     - ⚠️ Safety & Security
     - 🔊 Noise Pollution
     - 🏛️ Public Services
     - 🌱 Environment
     - 🏥 Health & Sanitation
     - 📝 Other
   - Enter Subject (Required)
   - Enter Detailed Description (Required)

4. **Location Selection**
   - Select Barangay from dropdown (40 barangays of Dulag)
   - Choose location method:
     - **GPS Location**: Click "Use My Current Location"
     - **Interactive Map**: Click "Open Map" and click on map
     - **Manual Entry**: Type specific location details

5. **Evidence Upload**
   - Upload photos or documents
   - Drag and drop functionality
   - File preview with size information

6. **Priority Selection**
   - Low - Can wait
   - Medium - Normal (Default)
   - High - Important
   - Urgent - Emergency

#### **Step 3: Form Submission**
1. **Form Validation**
   - Client-side validation for required fields
   - Server-side validation and sanitization
   - File upload validation

2. **Data Processing**
   - Generate unique complaint number (CCS + Year + Month + Random)
   - Save complaint to database
   - Handle file uploads to server
   - Log status change

3. **Notification**
   - Send email confirmation to citizen (if email provided)
   - Include complaint number and details

4. **Success Page**
   - Display complaint number
   - Show next steps
   - Provide tracking information

---

### **PHASE 2: ADMIN MANAGEMENT**

#### **Step 1: Admin Authentication**
1. **Admin visits login page** (`login.php`)
2. **Enters credentials** (username/password)
3. **System validates credentials** against database
4. **Session created** with user information
5. **Redirect to admin dashboard**

#### **Step 2: Admin Dashboard**
1. **View Statistics**
   - Total complaints
   - Pending complaints
   - In progress complaints
   - Resolved complaints

2. **Recent Complaints List**
   - Latest submitted complaints
   - Quick access to complaint details
   - Status indicators

3. **Recent Announcements**
   - Latest published announcements
   - Quick management access

#### **Step 3: Complaint Management**
1. **View All Complaints** (`admin/complaints.php`)
   - Filter by status, category, date
   - Search by complaint number or subject
   - Sort by priority, date, status

2. **Complaint Details** (`admin/complaint_details.php`)
   - View full complaint information
   - See attached files
   - View status history
   - Add notes and updates

3. **Complaint Processing**
   - **Assign to Officer**: Select responsible officer
   - **Update Status**: Change complaint status
   - **Add Notes**: Internal notes and updates
   - **Upload Proof**: Evidence of actions taken
   - **Mark as Resolved**: Complete the complaint

#### **Step 4: Announcement Management**
1. **View Announcements** (`admin/announcements.php`)
   - List all announcements (published and drafts)
   - Filter by status and priority

2. **Create Announcement**
   - Fill announcement form
   - Set priority (Normal/High)
   - Choose publish status (Draft/Published)
   - Save to database

3. **Edit/Delete Announcements**
   - Modify existing announcements
   - Delete unwanted announcements
   - Change publish status

---

### **PHASE 3: COMPLAINT LIFECYCLE**

#### **Status Flow:**
```
PENDING → IN_PROGRESS → UNDER_REVIEW → RESOLVED → CLOSED
```

#### **Detailed Process:**

1. **PENDING Status**
   - Complaint submitted by citizen
   - Waiting for admin review
   - No action taken yet

2. **IN_PROGRESS Status**
   - Admin assigns to officer
   - Officer begins investigation
   - Active work being done

3. **UNDER_REVIEW Status**
   - Officer completed initial action
   - Waiting for verification
   - May need additional information

4. **RESOLVED Status**
   - Issue has been addressed
   - Solution implemented
   - Citizen notified

5. **CLOSED Status**
   - Complaint fully completed
   - Citizen feedback collected
   - Case archived

---

### **PHASE 4: PUBLIC ACCESS**

#### **Step 1: View Announcements**
1. **Citizen visits announcements page** (`announcements.php`)
2. **System fetches published announcements** from database
3. **Displays announcements** with:
   - Title and content
   - Author and date
   - Priority indicators
   - High priority badges

#### **Step 2: Review System**
1. **Citizen can review resolved complaints**
2. **Provide feedback** on resolution quality
3. **Rate the service** (1-5 stars)
4. **Submit anonymous feedback**

---

## 🔄 **Data Flow Architecture**

### **Frontend to Backend:**
```
User Interface (HTML/CSS/JS) 
    ↓
Form Submission (POST)
    ↓
PHP Backend Processing
    ↓
Database Operations (MySQL)
    ↓
File Storage (Uploads)
    ↓
Email Notifications (SMTP)
```

### **Database Operations:**
1. **Complaints Table**: Store complaint data
2. **Users Table**: Admin and officer information
3. **Announcements Table**: Public announcements
4. **Attachments Table**: File metadata
5. **Status History Table**: Complaint status changes

---

## 🎯 **Key Features Flow**

### **1. Quick Templates**
```
User clicks template → Form fields populated → User reviews → Submit
```

### **2. Location Selection**
```
GPS: Get location → Reverse geocoding → Update field
Map: Click location → Update coordinates → Update field  
Manual: Type location → Validate → Update field
```

### **3. File Upload**
```
Select files → Validate type/size → Upload to server → Save metadata → Preview
```

### **4. Email Notifications**
```
Event triggered → Generate content → Send email → Log result
```

---

## 📊 **User Roles and Permissions**

### **Public Users (Citizens):**
- ✅ Submit complaints
- ✅ View announcements
- ✅ Review system
- ✅ Track complaint status

### **Admin Users:**
- ✅ Manage all complaints
- ✅ Create/edit/delete announcements
- ✅ Assign complaints to officers
- ✅ Update complaint status
- ✅ Generate reports
- ✅ Manage users

### **Officer Users:**
- ✅ View assigned complaints
- ✅ Update complaint status
- ✅ Add notes and proof
- ✅ Mark complaints as resolved

---

## 🔧 **Technical Flow**

### **1. Form Processing:**
```
Client-side validation → Server-side validation → Database insertion → File handling → Email notification → Success response
```

### **2. Authentication:**
```
Login attempt → Credential validation → Session creation → Role assignment → Dashboard access
```

### **3. File Upload:**
```
File selection → Type validation → Size check → Server upload → Database metadata → Success confirmation
```

### **4. Database Operations:**
```
Query preparation → Parameter binding → Execution → Result processing → Error handling
```

---

## 🚀 **System Benefits**

### **For Citizens:**
- **Easy Access**: 24/7 online complaint submission
- **Quick Process**: Pre-filled templates for common issues
- **Precise Location**: GPS and interactive map integration
- **Transparency**: Real-time status tracking
- **Evidence Support**: Photo and document uploads

### **For Government:**
- **Efficient Management**: Centralized complaint database
- **Better Organization**: Categorized and prioritized complaints
- **Data Analytics**: Comprehensive reporting and statistics
- **Resource Optimization**: Better allocation based on data
- **Accountability**: Clear audit trails and tracking

---

## 📈 **Success Metrics**

### **Operational Metrics:**
- Number of complaints submitted
- Average resolution time
- Citizen satisfaction scores
- System uptime and performance

### **User Engagement:**
- Daily/monthly active users
- Complaint submission rates
- Announcement view counts
- User feedback scores

---

*This system flow provides a complete understanding of how the Community Complaint System works, from initial citizen complaint submission through to final resolution and feedback collection.*
