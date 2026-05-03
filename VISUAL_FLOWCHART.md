# Community Complaint System - Visual Flowchart

## 🎯 **Main System Flowchart**

```mermaid
graph TD
    A[Citizen Visits Website] --> B{User Type?}
    B -->|Public User| C[View Homepage]
    B -->|Admin| D[Admin Login]
    
    C --> E[File a Complaint]
    C --> F[View Announcements]
    C --> G[Review System]
    
    D --> H[Admin Dashboard]
    
    E --> I[Complaint Form]
    I --> J[Choose Template or Custom]
    J --> K[Fill Personal Information]
    K --> L[Select Category]
    L --> M[Enter Description]
    M --> N[Select Location Method]
    
    N --> O{GPS Location?}
    N --> P{Interactive Map?}
    N --> Q{Manual Entry?}
    
    O --> R[Get Current Location]
    P --> S[Click on Map]
    Q --> T[Type Location]
    
    R --> U[Update Location Field]
    S --> U
    T --> U
    
    U --> V[Upload Evidence Files]
    V --> W[Set Priority Level]
    W --> X[Review Form]
    X --> Y{Form Valid?}
    
    Y -->|No| Z[Show Validation Errors]
    Z --> X
    Y -->|Yes| AA[Submit to Database]
    
    AA --> BB[Generate Complaint Number]
    BB --> CC[Save Complaint Data]
    CC --> DD[Handle File Uploads]
    DD --> EE[Send Email Notification]
    EE --> FF[Show Success Page]
    
    H --> GG[Manage Complaints]
    H --> HH[Manage Announcements]
    H --> II[View Reports]
    
    GG --> JJ[View Complaint List]
    JJ --> KK[Select Complaint]
    KK --> LL[Assign to Officer]
    LL --> MM[Update Status]
    MM --> NN[Add Resolution Notes]
    NN --> OO[Mark as Resolved]
    
    HH --> PP[Create Announcement]
    HH --> QQ[Edit Announcement]
    HH --> RR[Delete Announcement]
    PP --> SS[Publish to Public Page]
```

## 📋 **Complaint Submission Detailed Flow**

```mermaid
graph TD
    A[Start Complaint] --> B[Choose Template]
    B --> C{Template Selected?}
    C -->|Yes| D[Pre-fill Form Fields]
    C -->|No| E[Custom Complaint]
    
    D --> F[Personal Information]
    E --> F
    
    F --> G[Full Name Required]
    G --> H[Phone Number Required]
    H --> I[Email Optional]
    I --> J[Address Optional]
    
    J --> K[Select Category]
    K --> L{Category Options}
    L --> M[Waste Management]
    L --> N[Road Infrastructure]
    L --> O[Water Supply]
    L --> P[Safety Concerns]
    L --> Q[Other Categories]
    
    M --> R[Enter Subject]
    N --> R
    O --> R
    P --> R
    Q --> R
    
    R --> S[Enter Description]
    S --> T[Select Barangay]
    T --> U[Location Method]
    
    U --> V{GPS Location?}
    U --> W{Interactive Map?}
    U --> X{Manual Entry?}
    
    V --> Y[Request Permission]
    Y --> Z{Permission Granted?}
    Z -->|Yes| AA[Get Coordinates]
    Z -->|No| BB[Show Error]
    
    W --> CC[Open Map]
    CC --> DD[Click Location]
    DD --> EE[Update Coordinates]
    
    X --> FF[Type Location]
    FF --> GG[Validate Input]
    
    AA --> HH[Update Location Field]
    EE --> HH
    GG --> HH
    BB --> II[Fallback to Manual]
    II --> FF
    
    HH --> JJ[Upload Evidence]
    JJ --> KK[Set Priority]
    KK --> LL[Review Form]
    LL --> MM{Valid?}
    
    MM -->|No| NN[Show Errors]
    NN --> LL
    MM -->|Yes| OO[Submit Form]
    
    OO --> PP[Generate Number]
    PP --> QQ[Save to Database]
    QQ --> RR[Upload Files]
    RR --> SS[Send Email]
    SS --> TT[Success Page]
```

## 🔄 **Complaint Lifecycle Flow**

```mermaid
graph TD
    A[Complaint Submitted] --> B[Status: PENDING]
    B --> C[Admin Reviews]
    C --> D{Admin Decision}
    
    D -->|Assign| E[Assign to Officer]
    D -->|Reject| F[Mark as CLOSED]
    D -->|Need Info| G[Request More Info]
    
    E --> H[Status: IN_PROGRESS]
    H --> I[Officer Investigates]
    I --> J[Officer Takes Action]
    J --> K[Upload Proof]
    K --> L[Update Status]
    
    L --> M{Issue Resolved?}
    M -->|Yes| N[Status: RESOLVED]
    M -->|No| O[Status: UNDER_REVIEW]
    
    N --> P[Notify Citizen]
    P --> Q[Request Feedback]
    Q --> R[Status: CLOSED]
    
    O --> S[Further Investigation]
    S --> I
    
    G --> T[Citizen Responds]
    T --> C
```

## 🏛️ **Admin Management Flow**

```mermaid
graph TD
    A[Admin Login] --> B[Authentication]
    B --> C{Valid?}
    C -->|No| D[Show Error]
    C -->|Yes| E[Dashboard]
    
    E --> F[View Statistics]
    E --> G[Manage Complaints]
    E --> H[Manage Announcements]
    E --> I[Generate Reports]
    
    G --> J[View Complaint List]
    J --> K[Filter Options]
    K --> L[Select Complaint]
    L --> M[View Details]
    M --> N[Assign Officer]
    M --> O[Update Status]
    M --> P[Add Notes]
    M --> Q[Upload Proof]
    
    H --> R[View Announcements]
    R --> S[Add New]
    R --> T[Edit Existing]
    R --> U[Delete]
    R --> V[Publish/Unpublish]
    
    S --> W[Fill Form]
    W --> X[Set Priority]
    X --> Y[Choose Status]
    Y --> Z[Save to Database]
    Z --> AA[Display Public]
```

## 🗺️ **Location Selection Flow**

```mermaid
graph TD
    A[Location Selection] --> B{Method?}
    
    B -->|GPS| C[Request Permission]
    B -->|Map| D[Open Interactive Map]
    B -->|Manual| E[Enter Text]
    
    C --> F{Permission?}
    F -->|Yes| G[Get Coordinates]
    F -->|No| H[Show Error]
    
    G --> I[Reverse Geocoding]
    I --> J[Update Field]
    
    D --> K[Initialize Map]
    K --> L[Center on Dulag]
    L --> M[Add Marker]
    M --> N[User Clicks]
    N --> O[Update Coordinates]
    O --> J
    
    E --> P[Validate Input]
    P --> Q[Update Field]
    
    H --> R[Fallback Manual]
    R --> E
    
    J --> S[Location Saved]
    Q --> S
```

## 📧 **Notification System Flow**

```mermaid
graph TD
    A[System Event] --> B{Event Type?}
    
    B -->|Complaint Submitted| C[Send Confirmation]
    B -->|Status Updated| D[Send Status Update]
    B -->|Complaint Resolved| E[Send Resolution]
    B -->|Announcement Published| F[Send Announcement]
    
    C --> G[Generate Email]
    D --> G
    E --> G
    F --> G
    
    G --> H[Include Details]
    H --> I[Send via SMTP]
    I --> J{Success?}
    
    J -->|Yes| K[Log Success]
    J -->|No| L[Log Error]
    
    K --> M[End]
    L --> N[Retry]
    N --> I
```

## 🔐 **Authentication Flow**

```mermaid
graph TD
    A[User Access] --> B{User Type?}
    
    B -->|Public| C[Allow Access]
    B -->|Admin| D[Check Session]
    
    D --> E{Valid Session?}
    E -->|No| F[Redirect Login]
    E -->|Yes| G[Check Role]
    
    G --> H{Admin Role?}
    H -->|Yes| I[Allow Admin]
    H -->|No| J[Redirect Public]
    
    F --> K[Login Form]
    K --> L[Validate Credentials]
    L --> M{Valid?}
    M -->|Yes| N[Create Session]
    M -->|No| O[Show Error]
    
    N --> P[Set Variables]
    P --> Q[Dashboard]
    
    I --> R[Admin Panel]
    C --> S[Public Pages]
```

## 📊 **Data Architecture Flow**

```mermaid
graph LR
    A[Frontend<br/>HTML/CSS/JS] --> B[PHP Backend]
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
    A[Website Load] --> B[Load Header]
    B --> C[Load Navigation]
    C --> D[Load Content]
    
    D --> E{Page Type?}
    E -->|Home| F[Hero Section]
    E -->|Complaint| G[Form Sections]
    E -->|Announcements| H[Announcement List]
    E -->|Admin| I[Admin Dashboard]
    
    F --> J[Quick Templates]
    J --> K[User Clicks]
    K --> L[Populate Fields]
    
    G --> M[Personal Info]
    M --> N[Complaint Details]
    N --> O[Location Section]
    O --> P[Evidence Section]
    P --> Q[Submit Button]
    
    H --> R[Fetch Announcements]
    R --> S[Display Cards]
    
    I --> T[Load Statistics]
    T --> U[Load Complaints]
    U --> V[Load Announcements]
```

## 🔧 **Error Handling Flow**

```mermaid
graph TD
    A[Error Occurs] --> B{Error Type?}
    
    B -->|Database| C[Log Database Error]
    B -->|Upload| D[Log Upload Error]
    B -->|Validation| E[Show Validation]
    B -->|Session| F[Redirect Login]
    
    C --> G[User Message]
    D --> H[Upload Error]
    E --> I[Highlight Fields]
    F --> J[Clear Session]
    
    G --> K[Log Details]
    H --> K
    I --> L[Allow Correction]
    J --> M[Login Form]
    
    K --> N[Send Report]
    L --> O[Re-validate]
    M --> P[Re-authenticate]
    
    N --> Q[End]
    O --> R[Continue]
    P --> S[Resume]
```

---

## 🛠️ **How to Use These Flowcharts**

### **For Draw.io:**
1. Go to [draw.io](https://app.diagrams.net/)
2. Create new diagram
3. Go to "Arrange" → "Insert" → "Advanced" → "Mermaid"
4. Copy any Mermaid code above
5. Paste and auto-generate

### **For Mermaid Live:**
1. Go to [mermaid.live](https://mermaid.live/)
2. Copy any Mermaid code
3. Paste in editor
4. View rendered flowchart

### **Customization:**
- Change colors with `classDef`
- Modify shapes with node types
- Add details by expanding sections
- Combine multiple flowcharts

---

*These visual flowcharts provide a complete graphical representation of your Community Complaint System's functionality and processes.*
