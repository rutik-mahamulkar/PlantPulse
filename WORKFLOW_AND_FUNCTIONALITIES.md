# PlantPulse - Workflow & Functionalities

## System Overview
PlantPulse is an e-commerce platform for buying and selling plants with two user roles:
- **Customers**: Browse, purchase, and review plants
- **Administrators**: Manage inventory, orders, users, and operations

---

## User Workflows

### 1. Authentication
**Registration**: User fills form → System validates → Hashes password → Creates account → Generates JWT → Auto-login → Redirect to plants page

**OTP Login**: Enter email → System sends 6-digit OTP (5min validity) → User enters OTP → System validates → Generates JWT → Login → Redirect based on role

**Traditional Login**: Enter credentials → System validates → Generates JWT → Stores in localStorage → Redirects (Admin→Dashboard, User→Plants)

### 2. Plant Browsing
**Browse**: Load plants page → Display all plants with images, prices, stock → Search by name → Filter by category/price → Sort by name/price/newest → Real-time results

**View Details**: Click plant → Show large image, name, price, stock, description, reviews → Select quantity → Add to cart or buy now

**Search**: Enter term in home/plants page → Searches plant names & scientific names → Real-time filtering → Home search redirects to plants page with query parameter

### 3. Shopping Cart
**Add**: Click "Add to Cart" → Check login & stock → If item exists: update quantity, else: create new entry → Update cart count

**Manage**: View cart → Display items with images, prices, quantities → Update quantities → Remove items → Clear cart → All changes sync to database

**Persistence**: Cart stored in database → Persists across sessions/devices → Cleared on order placement or manual clear

### 4. Checkout & Orders
**Checkout**: Click "Proceed to Checkout" → Validate cart & stock → Display order summary → Fill shipping info (name, phone, address, city, state, PIN) → Add notes → Select COD payment

**Place Order**: Click "Place Order" → Validate fields → Create order → Generate order number (ORD-YYYYMMDD-XXXXX) → Create order items → Reduce stock → Clear cart → Set status to "pending" → Show confirmation → Redirect to order details

**View Orders**: Navigate to Orders → Display all orders with number, date, amount, status, payment status → Sort by date → Click to view details or cancel

**Order Details**: View order number, date, payment info, shipping address, items with images, totals → Cancel if pending

**Cancel**: Click "Cancel Order" → Check if pending → Update status to "cancelled" → Restore stock → Show confirmation

### 5. Reviews
**Submit**: View plant details → Scroll to reviews → Fill rating (1-5 stars) & text → Submit → Validate (authenticated, not duplicate, valid rating) → Save to database → Display immediately

**View**: Any visitor can view → Shows username, rating, text, date → Sorted by newest → Displays average rating & count

### 6. Profile
**View**: Click profile icon → Display username, email, registration date, order statistics (total, pending, completed, spent)

**Update**: Click "Edit Profile" → Update username, email, phone, address → Validate → Save to database → Show success → Refresh display

---

## Admin Workflows

### 1. Dashboard
**Overview**: Login → Redirect to dashboard → Display total sales, orders, users, plants → Recent orders table → Quick action buttons

**Navigation**: Sidebar access to Dashboard, Plants, Orders, Users, Payments, Feedbacks, Settings

### 2. Plant Management
**View**: Click "Plants" → Display table with ID, image, name, category, price, stock, actions → Search, sort, paginate

**Add**: Click "Add Plant" → Fill form (name, scientific name, category, price, stock, discount, description, care instructions, image) → Validate → Upload image → Generate unique filename → Save to database → Success message

**Edit**: Click "Edit" → Modal with pre-filled data → Modify fields → Upload new image (optional) → Validate → Update database → Refresh table

**Delete**: Click "Delete" → Confirm → Check for pending orders → If safe: delete record & image → Show success

### 3. Order Management
**View**: Click "Orders" → Display table with order number, customer, date, amount, status, payment status → Search, filter by status/date, sort, export

**Update Status**: Click order → View details → Update order status (pending/processing/shipped/delivered/cancelled) → Update payment status (pending/paid/failed) → Save → Customer sees update

**Details**: View order timeline, customer info, shipping address, payment details, items, notes, status history → Print, download invoice, contact customer

### 4. User Management
**View**: Click "Users" → Display table with ID, username, email, role, registration date → Search, filter by role, sort

**Edit**: Click "Edit" → Modify username, email, role (user/admin), status → Validate → Update database → Success message

**Delete**: Click "Delete" → Confirm → Check for pending orders → If safe: delete account & data → Show warning if dependencies exist

### 5. Payment Management
**View**: Click "Payments" → Display table with payment ID, order number, customer, amount, method, status, date → Filter by status/date, search, export

**Approval**: Review COD orders → Approve (mark "Paid") or reject (mark "Failed") → Add notes → Updates reflect in order details & reports

### 6. Category Management
**View**: Click "Settings" → Display categories with ID, name, plant count, actions

**Add**: Click "Add Category" → Enter name → Validate (not empty, unique) → Create → Available immediately in plant forms

**Edit/Delete**: Edit: update name → affects all plants | Delete: check if empty → delete or show warning

### 7. Feedback Management
**View**: Click "Feedbacks" → Display table with review ID, customer name, email, plant name, rating, text, date → Filter by rating, search, sort, export

**Reports**: Click "Generate Report" → Select type (all/date range/rating) → Generate PDF or Excel → Downloads formatted report with header, date, data, statistics

---

## Technical Workflows

### 1. JWT Authentication
**Login**: Submit credentials → Validate → Generate JWT (user_id, email, role, 24hr expiry) → Return token → Store in localStorage → Include in all API requests (Authorization: Bearer <token>)

**Validation**: API receives request → AuthMiddleware extracts token → Verifies signature & expiration → If valid: extract user data & proceed | If invalid: return 401 & redirect to login

### 2. API Request Flow
**Frontend**: User action → Call API wrapper → Construct URL → Add auth header → Set method (GET/POST/PUT/DELETE) → Add body → Send fetch request

**Backend**: Apache receives → .htaccess rewrites URL → Routes to index.php → Parse URL (resource, action, ID) → Load controller → Execute method (validate, check auth, database ops, prepare response) → Return JSON

**Response**: Receive JSON → Check success → If successful: update UI & show message | If error: show error & handle

### 3. Image Upload
Select file → Validate (type: jpg/png/webp, size: max 5MB) → Create FormData → POST to /api/upload/plant-image → Backend validates → Generate unique filename (plant_[hash]_[timestamp].[ext]) → Move to uploads/plants/ → Return path → Include in plant creation/update → Store path in database → Display using path

### 4. Cart Synchronization
**Add**: POST /api/cart/add → Check auth, plant exists, stock → If exists: UPDATE quantity | If new: INSERT row → Return cart → Update icon

**Update**: PUT /api/cart/update/{id} → Validate quantity > 0 & stock → Update database → Return cart → Recalculate totals

**Remove**: DELETE /api/cart/remove/{id} → Delete cart item → Return success → Remove from UI → Recalculate

### 5. Order Processing
**Create**: Submit checkout → Validate → POST /api/orders/create → Start transaction → Create order → Generate number → Create order items → Reduce stock → Clear cart → Commit → If fails: rollback | If success: return details → Show confirmation → Redirect

**Update**: Admin changes status → PUT /api/orders/{id}/status → Validate admin auth & transition → Update record → Optional email → Return updated order → Refresh display

### 6. Search & Filter
**Search**: Type in search box → Keyup event → Call applyFilters() → Filter local array (plant_name, scientific_name, case-insensitive) → Update display → Show count

**Category**: Check checkbox → Add to selectedCategories → Call applyFilters() → Filter by category_id → Update display

**Price**: Select range → Call applyFilters() → Filter by price >= min AND <= max → Update display

**Combined**: All filters work together → Applied in sequence (search → category → price → sort) → Show plants matching ALL criteria

### 7. Report Generation
**PDF**: Click "Generate PDF" → Call report-generator.js → Collect data → Format table → Use jsPDF (create doc, add header, title, date, table, format) → Trigger download → Save as [Type]_Report_[Date].pdf

**Excel**: Click "Export Excel" → Collect data → Format as CSV (header, data rows, comma-separated) → Create Blob → Trigger download → Save as [Type]_Export_[Date].csv

---

## Key Features

### Stock Management
Real-time tracking | Auto reduction on order | Restoration on cancellation | Low stock warnings | Out of stock prevention

### Discount System
Percentage-based | Applied at plant level | Shows original & discounted price | Calculated in cart & checkout

### Order Status
**Pending**: Awaiting processing | **Processing**: Being prepared | **Shipped**: Dispatched | **Delivered**: Completed | **Cancelled**: Cancelled

### Payment Status
**Pending**: Not received | **Paid**: Confirmed | **Failed**: Failed

### Security
Password hashing (bcrypt) | JWT authentication | SQL injection prevention | XSS protection | CSRF protection | Role-based access | Secure uploads | Input validation

### Performance
Lazy loading images | Minified CSS/JS | Database indexing | Efficient queries | Caching | Optimized images

### Responsive Design
Mobile-first | Breakpoints: Mobile <768px, Tablet 768-1024px, Desktop >1024px | Touch-friendly | Optimized images

---

## Summary
PlantPulse provides a complete e-commerce solution with intuitive UX, comprehensive admin controls, secure authentication, real-time updates, responsive design, robust error handling, and scalable architecture. The system handles the entire customer journey from browsing to purchase while giving administrators full control over inventory, orders, and business operations.
