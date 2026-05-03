# Community Complaint System - Complete Flowchart

## 🎯 **System Overview Flowchart**

```mermaid
graph TD
    A[Citizen Visits Website] --> B{User Type?}
    B -->|Public User| C[View Homepage]
    B -->|Admin| D[Admin Login]
    
    C --> E[File Complaint]
    C --> F[View Announcements]
    C --> G[Review System]
    
    D --> H[Admin Dashboard]
    
    E --> I[Complaint Form]
    I --> J[Fill Personal Info]
    J --> K[Select Category]
    K --> L[Enter Description]
    L --> M[Select Location]
    M --> N[Upload Evidence]
    N --> O[Set Priority]
    O --> P[Submit Complaint]
    
    P --> Q[Generate Complaint Number]
    Q --> R[Save to Database]
    R --> S[Send Email Notification]
    S --> T[Redirect to Success Page]
    
    H --> U[Manage Complaints]
    H --> V[Manage Announcements]
    H --> W[View Reports]
    H --> X[User Management]
    
    U --> Y[View Complaint List]
    Y --> Z[Assign to Officer]
    Z --> AA[Update Status]
    AA --> BB[Add Resolution Notes]
    BB --> CC[Mark as Resolved]
    
    V --> DD[Create Announcement]
    V --> EE[Edit Announcement]
    V --> FF[Delete Announcement]
    V --> GG[Publish/Unpublish]
```

## 📋 **Complaint Submission Process**

```mermaid
graph TD
    A[Start Complaint Submission] --> B[Choose Template or Custom]
    B --> C[Fill Personal Information]
    C --> D[Select Complaint Category]
    D --> E[Enter Subject & Description]
    E --> F[Select Barangay]
    F --> G{Location Method?}
    
    G -->|GPS| H[Get Current Location]
    G -->|Map| I[Click on Interactive Map]
    G -->|Manual| J[Enter Location Text]
    
    H --> K[Update Location Field]
    I --> K
    J --> K
    
    K --> L[Upload Evidence Files]
    L --> M[Set Priority Level]
    M --> N[Review Form]
    N --> O{Form Valid?}
    
    O -->|No| P[Show Validation Errors]
    P --> N
    O -->|Yes| Q[Submit to Database]
    
    Q --> R[Generate Complaint Number]
    R --> S[Save Complaint Data]
    S --> T[Handle File Uploads]
    T --> U[Log Status Change]
    U --> V[Send Email Notification]
    V --> W[Redirect to Success Page]
```

## 🔄 **Complaint Lifecycle Management**

```mermaid
graph TD
    A[Complaint Submitted] --> B[Status: Pending]
    B --> C[Admin Reviews Complaint]
    C --> D{Admin Decision}
    
    D -->|Assign| E[Assign to Officer]
    D -->|Reject| F[Mark as Closed]
    D -->|Need More Info| G[Request Additional Info]
    
    E --> H[Status: In Progress]
    H --> I[Officer Investigates]
    I --> J[Officer Takes Action]
    J --> K[Upload Proof of Action]
    K --> L[Update Status]
    
    L --> M{Issue Resolved?}
    M -->|Yes| N[Status: Resolved]
    M -->|No| O[Status: Under Review]
    
    N --> P[Notify Citizen]
    P --> Q[Request Feedback]
    Q --> R[Status: Closed]
    
    O --> S[Further Investigation]
    S --> I
    
    G --> T[Citizen Provides Info]
    T --> C
```

## 🏛️ **Admin Management Process**

```mermaid
graph TD
    A[Admin Login] --> B[Authentication Check]
    B --> C{Valid Credentials?}
    C -->|No| D[Show Error Message]
    C -->|Yes| E[Load Dashboard]
    
    E --> F[View Statistics]
    E --> G[Manage Complaints]
    E --> H[Manage Announcements]
    E --> I[Generate Reports]
    E --> J[User Management]
    
    G --> K[View Complaint List]
    K --> L[Filter by Status/Category]
    L --> M[Select Complaint]
    M --> N[View Details]
    N --> O[Assign to Officer]
    N --> P[Update Status]
    N --> Q[Add Notes]
    N --> R[Upload Proof]
    
    H --> S[View Announcements]
    S --> T[Add New Announcement]
    S --> U[Edit Existing]
    S --> V[Delete Announcement]
    S --> W[Publish/Unpublish]
    
    T --> X[Fill Announcement Form]
    X --> Y[Set Priority Level]
    Y --> Z[Choose Publish Status]
    Z --> AA[Save to Database]
    AA --> BB[Display on Public Page]
```

## 🗺️ **Location Selection Process**

```mermaid
graph TD
    A[Location Selection] --> B{Selection Method?}
    
    B -->|GPS| C[Get Current Location]
    B -->|Map| D[Open Interactive Map]
    B -->|Manual| E[Enter Text Location]
    
    C --> F[Request Geolocation Permission]
    F --> G{Permission Granted?}
    G -->|Yes| H[Get Coordinates]
    G -->|No| I[Show Error Message]
    
    H --> J[Reverse Geocoding]
    J --> K[Update Location Field]
    
    D --> L[Initialize Leaflet Map]
    L --> M[Center on Dulag]
    M --> N[Add Draggable Marker]
    N --> O[User Clicks/Drags Marker]
    O --> P[Update Coordinates]
    P --> K
    
    E --> Q[User Types Location]
    Q --> R[Validate Input]
    R --> S[Update Location Field]
    
    K --> T[Location Saved]
    S --> T
    I --> U[Fallback to Manual Entry]
    U --> E
```

## 📧 **Notification System**

```mermaid
graph TD
    A[System Event Triggered] --> B{Event Type?}
    
    B -->|Complaint Submitted| C[Send Confirmation Email]
    B -->|Status Updated| D[Send Status Update Email]
    B -->|Complaint Resolved| E[Send Resolution Email]
    B -->|Announcement Published| F[Send Announcement Notification]
    
    C --> G[Generate Email Content]
    D --> G
    E --> G
    F --> G
    
    G --> H[Include Complaint Number]
    H --> I[Include Status Information]
    I --> J[Include Contact Details]
    J --> K[Send via SMTP]
    
    K --> L{Email Sent Successfully?}
    L -->|Yes| M[Log Success]
    L -->|No| N[Log Error & Retry]
    
    M --> O[End Process]
    N --> P[Retry Attempt]
    P --> K
```

## 🔐 **Authentication & Security**

```mermaid
graph TD
    A[User Access Request] --> B{User Type?}
    
    B -->|Public| C[Allow Public Access]
    B -->|Admin| D[Check Session]
    
    D --> E{Valid Session?}
    E -->|No| F[Redirect to Login]
    E -->|Yes| G[Check User Role]
    
    G --> H{Admin Role?}
    H -->|Yes| I[Allow Admin Access]
    H -->|No| J[Redirect to Public]
    
    F --> K[Login Form]
    K --> L[Validate Credentials]
    L --> M{Valid Login?}
    M -->|Yes| N[Create Session]
    M -->|No| O[Show Error Message]
    
    N --> P[Set Session Variables]
    P --> Q[Redirect to Dashboard]
    
    I --> R[Admin Dashboard]
    C --> S[Public Pages]
```

## 📊 **Data Flow Architecture**

```mermaid
graph LR
    A[Frontend - HTML/CSS/JS] --> B[PHP Backend]
    B --> C[MySQL Database]
    B --> D[File Storage]
    B --> E[Email Service]
    
    C --> F[Complaints Table]
    C --> G[Users Table]
    C --> H[Announcements Table]
    C --> I[Attachments Table]
    
    D --> J[Upload Directory]
    D --> K[Proof Files]
    D --> L[User Files]
    
    E --> M[SMTP Server]
    E --> N[Email Templates]
    
    F --> O[Complaint Data]
    G --> P[User Data]
    H --> Q[Announcement Data]
    I --> R[File Metadata]
```

## 🎨 **User Interface Flow**

```mermaid
graph TD
    A[Website Load] --> B[Load Header with Logo]
    B --> C[Load Navigation Menu]
    C --> D[Load Main Content]
    
    D --> E{Page Type?}
    E -->|Home| F[Show Hero Section]
    E -->|Complaint Form| G[Load Form Sections]
    E -->|Announcements| H[Load Announcement List]
    E -->|Admin| I[Load Admin Dashboard]
    
    F --> J[Show Quick Templates]
    J --> K[User Clicks Template]
    K --> L[Populate Form Fields]
    
    G --> M[Personal Information Section]
    M --> N[Complaint Details Section]
    N --> O[Location Section]
    O --> P[Evidence Section]
    P --> Q[Submit Button]
    
    H --> R[Fetch Published Announcements]
    R --> S[Display Announcement Cards]
    
    I --> T[Load Admin Statistics]
    T --> U[Load Recent Complaints]
    U --> V[Load Recent Announcements]
```

## 🔧 **Error Handling Process**

```mermaid
graph TD
    A[System Error Occurs] --> B{Error Type?}
    
    B -->|Database Error| C[Log Database Error]
    B -->|File Upload Error| D[Log Upload Error]
    B -->|Validation Error| E[Show Validation Message]
    B -->|Session Error| F[Redirect to Login]
    
    C --> G[Display User-Friendly Message]
    D --> H[Show Upload Error]
    E --> I[Highlight Invalid Fields]
    F --> J[Clear Session Data]
    
    G --> K[Log Error Details]
    H --> K
    I --> L[Allow User to Correct]
    J --> M[Show Login Form]
    
    K --> N[Send Error Report]
    L --> O[Re-validate Form]
    M --> P[User Re-authenticates]
    
    N --> Q[End Process]
    O --> R[Continue Process]
    P --> S[Resume Operation]
```

---

## 📋 **How to Use These Flowcharts**

### **For Draw.io:**
1. Copy the Mermaid code from any section above
2. Go to [draw.io](https://app.diagrams.net/)
3. Create a new diagram
4. Go to "Arrange" → "Insert" → "Advanced" → "Mermaid"
5. Paste the Mermaid code
6. The flowchart will be automatically generated

### **For Other Tools:**
- **Mermaid Live Editor**: [mermaid.live](https://mermaid.live/)
- **GitHub**: Supports Mermaid in markdown files
- **VS Code**: Use Mermaid extension
- **Notion**: Supports Mermaid diagrams

### **Customization:**
- Modify colors by adding `classDef` definitions
- Change shapes by using different node types
- Add more details by expanding the flowchart sections
- Combine multiple flowcharts for comprehensive documentation

---

*These flowcharts provide a complete visual representation of your Community Complaint System's functionality, from user interaction to data processing and admin management.*