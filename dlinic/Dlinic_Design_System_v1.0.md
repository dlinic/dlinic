# Dlinic Design System

## Healthcare Platform --- UI/UX Foundation v1.0

**Brand:** Dlinic\
**Positioning:** Doctor + Clinic\
**Primary feeling:** Trusted · Modern · Simple · Human · Close\
**Design direction:** Premium Healthcare Technology

------------------------------------------------------------------------

## 1. Design Philosophy

Dlinic is not just an appointment-booking application. The UI should
communicate from the first second:

> Healthcare made simple.

The design is based on five principles:

1.  **Trust** --- Healthcare requires a calm, clear, reliable interface.
2.  **Simplicity** --- Core actions such as finding a doctor and booking
    an appointment should be short and obvious.
3.  **Human** --- Use doctor/patient imagery, avatars, and warm visual
    elements rather than a cold corporate interface.
4.  **Closeness** --- Dlinic brings doctors and patients closer, so the
    UI should feel friendly.
5.  **Technology** --- Healthcare + technology through cards, soft
    gradients, rounded surfaces, and subtle micro-interactions.

------------------------------------------------------------------------

## 2. Color System

### Primary --- Dlinic Blue

  Token           Value       Usage
  --------------- ----------- ----------------------
  `primary-900`   `#062B63`   Branding / dark text
  `primary-800`   `#073B7A`   Headings
  `primary-700`   `#0759A8`   Primary actions
  `primary-600`   `#0875D1`   Main brand blue
  `primary-500`   `#0A8FE8`   Interactive states
  `primary-400`   `#38B5F2`   Highlights
  `primary-100`   `#DCEFFF`   Backgrounds
  `primary-50`    `#F2F8FF`   Subtle backgrounds

The Primary Blue is the main Dlinic brand color. Use it for primary
buttons, important links, active states, and key brand elements.

### Secondary --- Dlinic Teal

``` text
teal-700   #008A96
teal-600   #00A6B5
teal-500   #12C2C9
teal-100   #DDF8F8
teal-50    #F0FCFC
```

Use for gradients, secondary actions, healthcare highlights, online
consultations, and selected positive visual elements.

### Semantic Colors

**Success**

``` text
success-600   #16A34A
success-100   #DCFCE7
success-50    #F0FDF4
```

**Warning**

``` text
warning-600   #D97706
warning-100   #FEF3C7
warning-50    #FFFBEB
```

**Error**

``` text
error-600     #DC2626
error-100     #FEE2E2
error-50      #FEF2F2
```

**Info**

``` text
info-600      #0284C7
info-100      #E0F2FE
info-50       #F0F9FF
```

### Neutral Colors

``` text
neutral-950   #0B172A
neutral-900   #12233F
neutral-800   #26364D
neutral-700   #475569
neutral-600   #64748B
neutral-500   #94A3B8
neutral-400   #CBD5E1
neutral-300   #E2E8F0
neutral-200   #EAF0F6
neutral-100   #F3F7FA
neutral-50    #F8FBFD

white         #FFFFFF
```

### Brand Gradient

``` text
#0759A8 → #0875D1 → #00A6B5
```

Use the gradient for hero sections, promotional cards, onboarding, major
visual highlights, and the app icon. Do not use gradients on every
component.

------------------------------------------------------------------------

## 3. Background System

### Page

`#F8FBFD`

### Surface

`#FFFFFF`

### Elevated Surface

`#FFFFFF` with a subtle shadow.

The overall interface should feel light, clean, and medical.

------------------------------------------------------------------------

## 4. Typography

### Font Families

**English:** Inter

**Arabic:** IBM Plex Sans Arabic

Alternative unified family: Noto Sans Arabic.

### Type Scale

  Style          Size / Line Height   Weight
  ------------ -------------------- --------
  Display                48 / 56 px      700
  H1                     36 / 44 px      700
  H2                     30 / 38 px      700
  H3                     24 / 32 px      600
  H4                     20 / 28 px      600
  Body Large             18 / 28 px      400
  Body                   16 / 24 px      400
  Body Small             14 / 20 px      400
  Caption                12 / 18 px      400
  Button                  14--16 px      600

### Typography Rules

-   Headings: `neutral-950`
-   Body: `neutral-700`
-   Secondary text: `neutral-500`
-   Links: `primary-600`
-   Avoid more than three font weights on one screen unless necessary.

------------------------------------------------------------------------

## 5. Spacing System

Use a **4px base grid**:

``` text
4
8
12
16
20
24
32
40
48
64
80
96
```

Key values:

-   4px --- micro
-   8px --- tight
-   12px --- compact
-   16px --- default
-   24px --- section
-   32px --- large
-   48px --- major section
-   64px --- hero

------------------------------------------------------------------------

## 6. Border Radius

``` text
radius-xs     6px
radius-sm     8px
radius-md     12px
radius-lg     16px
radius-xl     20px
radius-2xl    24px
radius-full   9999px
```

Recommended usage:

-   Buttons: 12--14px
-   Cards: 16--20px
-   Promotional cards: 20--24px
-   Avatars: 50%

------------------------------------------------------------------------

## 7. Shadows

Use very subtle shadows.

### Small

``` text
0 2px 8px rgba(6,43,99,.06)
```

### Medium

``` text
0 6px 20px rgba(6,43,99,.08)
```

### Large

``` text
0 12px 32px rgba(6,43,99,.10)
```

Dlinic is **not** a heavy-glassmorphism UI.

------------------------------------------------------------------------

## 8. Buttons

### Primary

``` text
Background: primary-600
Text: white
Radius: 12px
Height: 48px
```

Example: **Book Appointment**

### Gradient CTA

Use only for hero/promotional actions.

``` text
Blue → Teal
Text: White
```

### Secondary

``` text
Background: primary-50
Text: primary-700
Border: none
```

### Outline

``` text
Background: transparent
Border: neutral-300
Text: primary-700
```

### Ghost

No background. Use for secondary actions.

### Button States

Every interactive button must support:

``` text
Default
Hover
Pressed
Focus
Disabled
Loading
```

Loading replaces the text with a spinner while preserving the button
width.

------------------------------------------------------------------------

## 9. Inputs

Default input:

``` text
Height: 48px
Radius: 12px
Background: white
Border: #E2E8F0
Focus: primary-600
```

Large input:

``` text
Height: 52px
```

Error state uses `error-600`.

------------------------------------------------------------------------

## 10. Search

Search is a core Dlinic interaction.

Example:

``` text
[ 🔍  Search doctors, specialties, clinics... ]
```

It should be rounded, spacious, clear, and prominent on Mobile Home.

------------------------------------------------------------------------

## 11. Doctor Card

Doctor Card is one of the most important components.

It should support:

-   Doctor photo
-   Verification badge
-   Doctor name
-   Specialty
-   Rating
-   Reviews
-   Location
-   Experience
-   Consultation type
-   Price
-   CTA

Example structure:

``` text
┌─────────────────────────┐
│       Doctor Photo      │
│                     ♡   │
│                         │
├─────────────────────────┤
│ Dr. Ahmed Salah     ✓   │
│ General Practitioner    │
│ ⭐ 4.9  (320 reviews)   │
│ 📍 Alexandria           │
│                         │
│ [ Book Appointment ]    │
└─────────────────────────┘
```

------------------------------------------------------------------------

## 12. Doctor Profile

Sections:

``` text
Doctor Header
About
Specialties
Services
Experience
Education
Reviews
Availability
Location
Consultation Options
```

Primary CTA:

**Book Appointment**

On Mobile, prefer a sticky bottom CTA.

------------------------------------------------------------------------

## 13. Appointment Flow

Keep booking simple and progressive:

``` text
1. Specialty
      ↓
2. Doctor
      ↓
3. Date
      ↓
4. Time
      ↓
5. Confirmation
```

The user should always know where they are and what the next step is.

------------------------------------------------------------------------

## 14. Date Picker

Day cards:

``` text
MON
15
SEP
```

Selected: - Primary background - White text

Available: - White - Border

Unavailable: - Neutral background - Neutral text

------------------------------------------------------------------------

## 15. Time Slots

Use a grid:

``` text
09:00 AM
09:30 AM
10:00 AM
10:30 AM
11:00 AM
```

Selected: - `primary-600` - White text

Available: - `primary-50` - `primary-700`

------------------------------------------------------------------------

## 16. Appointment Status

  Status      Visual
  ----------- ----------------
  Confirmed   Green
  Pending     Amber
  Cancelled   Red
  Completed   Blue / Neutral
  No Show     Red / Gray

------------------------------------------------------------------------

## 17. Home Screen

The primary Home experience:

``` text
Greeting
↓
Search
↓
Specialties
↓
Top Doctors Near You
↓
Online Consultation Banner
↓
Upcoming Appointment
↓
Recommended Doctors
```

The Home screen is a **Healthcare Discovery Experience**, not a
traditional dashboard.

------------------------------------------------------------------------

## 18. Bottom Navigation

Mobile navigation:

``` text
Home
Appointments
Messages
Profile
```

Notifications can live in the top bar.

Active state: - Primary Blue

Inactive state: - Neutral-500

------------------------------------------------------------------------

## 19. Icons

Use one icon family throughout the product.

Preferred style:

**Rounded / Outline**

Sizes:

``` text
16px
20px
24px
```

Do not randomly mix filled, sharp, 3D, and outline icon styles.

------------------------------------------------------------------------

## 20. Medical Icons

Medical category icons should be:

-   Simple
-   Clear
-   Friendly
-   Non-intimidating

Core categories:

``` text
General Practice
Dentistry
Dermatology
Pediatrics
Cardiology
Gynecology
Orthopedics
```

------------------------------------------------------------------------

## 21. Avatar System

``` text
24px
32px
40px
48px
64px
80px
120px
```

Recommended:

-   Doctor profile: 80--120px
-   Lists: 48--56px
-   Chat: 40px

------------------------------------------------------------------------

## 22. Cards

### Standard Card

``` text
Background: white
Radius: 16px
Padding: 16px
Subtle border/shadow
```

### Highlight Card

``` text
Primary / Gradient
White text
Radius: 20px
```

### Info Card

``` text
primary-50
```

### Warning Card

``` text
warning-50
```

------------------------------------------------------------------------

## 23. Online Consultation

Online consultation has a distinct visual identity:

-   Teal + Blue
-   Video icon
-   Online status

Example:

``` text
┌──────────────────────────┐
│ Online Consultation      │
│ Anywhere, Anytime        │
│                          │
│ [ Consult Now → ]       │
└──────────────────────────┘
```

------------------------------------------------------------------------

## 24. Video Consultation UI

The video experience can be visually distinct while remaining within
Dlinic's system.

Background:

`Dark Navy`

Controls:

-   Circular buttons
-   Clear icons
-   Strong contrast

Core actions:

``` text
Mute
Camera
Speaker
Chat
End Call
```

End Call uses Error Red.

------------------------------------------------------------------------

## 25. Chat

### Patient bubble

``` text
primary-600
white text
```

### Doctor bubble

``` text
neutral-100
neutral-900 text
```

Unread state uses a Primary indicator.

------------------------------------------------------------------------

## 26. Notifications

Notification Center categories:

``` text
Appointment
Doctor
Payment
Prescription
Consultation
System
```

Each notification contains:

``` text
Icon
Title
Description
Time
Read state
```

------------------------------------------------------------------------

## 27. Empty States

Never show only:

> No Data

Use:

``` text
Illustration / Icon
Title
Helpful description
CTA
```

Example:

> **No upcoming appointments**\
> Book your next visit with a trusted doctor.

------------------------------------------------------------------------

## 28. Loading States

Use **Skeleton Loading** for content instead of a spinner.

Spinner is reserved for:

-   Button actions
-   Instant operations
-   Video connection
-   Short transitions

------------------------------------------------------------------------

## 29. Error States

Every error should explain:

1.  What happened?
2.  What can the user do?
3.  What action can recover?

Example:

> **We couldn't load your appointments.**\
> Please try again.

**\[ Try Again \]**

------------------------------------------------------------------------

## 30. Accessibility

Target:

**WCAG 2.2 AA**

Core requirements:

-   Appropriate contrast
-   Never rely on color alone
-   Touch targets at least 44×44px
-   Keyboard navigation on Web
-   Clear focus states
-   Screen-reader labels
-   Dynamic font support
-   Reduced motion support

------------------------------------------------------------------------

## 31. RTL / Arabic

Dlinic supports:

``` text
LTR → English
RTL → Arabic
```

RTL must be designed from the beginning.

Prefer logical CSS properties:

``` css
margin-inline-start
padding-inline-start
inset-inline-start
```

instead of hardcoded left/right values where appropriate.

------------------------------------------------------------------------

## 32. Responsive Breakpoints

``` text
Mobile:       < 640px
Tablet:       640px – 1023px
Desktop:      1024px – 1279px
Large Desktop: 1280px+
```

Use a **Mobile-first** approach.

------------------------------------------------------------------------

## 33. Mobile Rules

Mobile is the primary experience.

``` text
16px horizontal padding
48px minimum buttons
16px card padding
Bottom navigation
Sticky important CTA
```

Do not simply shrink the Desktop interface to fit Mobile.

------------------------------------------------------------------------

## 34. Desktop Rules

Recommended content width:

``` text
1200–1280px
```

Use:

-   Sidebar / top navigation
-   Large cards
-   Multi-column layouts
-   Same design tokens as Mobile

------------------------------------------------------------------------

## 35. Motion

Animation should be:

**Fast · Smooth · Meaningful**

``` text
Fast:   120ms
Normal: 200ms
Slow:   300ms
```

Preferred easing:

`ease-out`

Avoid excessive animation.

------------------------------------------------------------------------

## 36. Micro-interactions

Examples:

### Favorite Doctor

Heart transitions from outline to filled.

### Appointment Booked

Button transitions to a success state.

### Online Doctor

Use a small live indicator.

### Verification

Use a blue check badge.

------------------------------------------------------------------------

## 37. Logo Usage

The Dlinic logo should have:

``` text
Primary
Dark
Light
Monochrome
App Icon
```

Never:

-   Change proportions
-   Add random shadows
-   Change brand colors
-   Rotate
-   Compress/distort
-   Place on unsuitable backgrounds

------------------------------------------------------------------------

## 38. App Icon

The app icon uses the Dlinic symbol without the wordmark.

It must work clearly across:

-   iOS
-   Android
-   Favicon
-   Notifications
-   Shortcuts

------------------------------------------------------------------------

## 39. Photography

Doctor photography should feel:

-   Professional
-   Human
-   Friendly
-   Natural
-   High quality

Avoid obvious stock-photo aesthetics, exaggerated expressions, overly
formal imagery, and dark compositions.

------------------------------------------------------------------------

## 40. Content Style

Voice:

**Clear · Human · Reassuring**

Prefer:

> **Book an Appointment**

over:

> Proceed to Appointment Scheduling

Prefer:

> **We couldn't sign you in.**

over:

> Authentication Failed

------------------------------------------------------------------------

## 41. Core CTA Language

Use simple action-oriented labels:

``` text
Book Appointment
Consult Online
Find a Doctor
View Profile
Choose Time
Confirm Appointment
Join Consultation
View Prescription
```

------------------------------------------------------------------------

## 42. Brand Voice

Dlinic should feel like:

> **A trusted healthcare companion.**

Not:

> A complicated medical system.

Tone:

``` text
Professional
Warm
Simple
Confident
Reassuring
```

------------------------------------------------------------------------

## 43. Design Token Architecture

The system should be implemented as reusable design tokens.

Example:

``` text
color.primary.600
color.primary.50

color.teal.600

color.success.600
color.error.600

color.text.primary
color.text.secondary

surface.default
surface.elevated

radius.sm
radius.md
radius.lg

spacing.1
spacing.2
spacing.4
spacing.6
spacing.8

font.body
font.heading
```

------------------------------------------------------------------------

## 44. Component Library

Core component library:

``` text
Button
IconButton
Input
SearchInput
Select
Dropdown
Checkbox
Radio
Switch
Textarea

Avatar
Badge
Chip
Tag

Card
DoctorCard
ClinicCard
AppointmentCard
PrescriptionCard

DoctorProfile
Rating
Review

DatePicker
TimeSlot
Calendar

BottomNavigation
TopBar
Sidebar
Tabs

Modal
BottomSheet
Toast
Snackbar
Alert

Skeleton
EmptyState
ErrorState

ChatBubble
MessageInput

VideoControls
ConsultationStatus
```

------------------------------------------------------------------------

## 45. Component States

Every interactive component should support:

``` text
Default
Hover
Focus
Pressed
Selected
Disabled
Loading
Error
Success
```

Do not design components around only their default state.

------------------------------------------------------------------------

## 46. Figma Structure

Recommended Figma organization:

``` text
Dlinic
│
├── Foundations
│   ├── Colors
│   ├── Typography
│   ├── Spacing
│   ├── Radius
│   ├── Shadows
│   └── Icons
│
├── Components
│   ├── Buttons
│   ├── Inputs
│   ├── Cards
│   ├── Navigation
│   ├── Appointment
│   └── Healthcare
│
├── Patterns
│   ├── Search
│   ├── Booking
│   ├── Doctor Discovery
│   └── Consultation
│
├── Screens
│   ├── Auth
│   ├── Home
│   ├── Doctors
│   ├── Doctor Profile
│   ├── Booking
│   ├── Appointments
│   ├── Messages
│   ├── Consultation
│   └── Profile
│
└── Prototypes
```

------------------------------------------------------------------------

## 47. Golden Rule

Any new Dlinic screen should not start with:

> "Let's make a nice design."

It should start with:

> **Which existing design tokens and components can solve this
> problem?**

The rule:

**New screen ≠ New design language.**

Every screen should feel like it belongs to the same product.

------------------------------------------------------------------------

## 48. Dlinic Visual Formula

``` text
Deep Navy
      +
Dlinic Blue
      +
Teal
      +
White Space
      +
Rounded Cards
      +
Human Photography
      +
Simple Icons
      +
Soft Shadows
      +
Clear Typography
      =
Dlinic
```

------------------------------------------------------------------------

## 49. Final Design Direction

Dlinic should feel like:

> **Modern healthcare technology with the warmth of a trusted doctor.**

Not:

> Another medical booking application.

The UI should be:

**Premium + Friendly + Trustworthy + Extremely Easy to Use**

------------------------------------------------------------------------

## Version

**Dlinic Design System v1.0**

This is the baseline for the product. Future changes to the visual
identity should happen through explicit design decisions rather than
ad-hoc changes per screen.

The system is intended to support:

-   Flutter Mobile
-   Web Application
-   White-label Doctor / Clinic Apps
-   Future Dlinic products and modules
