# PlantPulse - Nursery Management System

A comprehensive nursery management system built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

### User Features
- User registration and authentication
- Browse plants by category
- Search and filter plants
- Shopping cart management
- Wishlist functionality
- Order placement and tracking
- Product reviews and ratings
- Consultation booking
- Membership plans
- Profile management
- **🩺 AI Plant Doctor** - Upload plant photos for instant diagnosis and treatment recommendations

### Admin Features
- Dashboard with analytics
- Plant inventory management
- Order management
- User management
- Review moderation
- Consultation management
- Sales analytics and reports
- Business intelligence dashboard

## Technology Stack

### Backend
- PHP 7.4+
- MySQL 8.0+
- JWT Authentication
- PDO for database operations

### Frontend
- HTML5
- CSS3 (with CSS Variables)
- Vanilla JavaScript (ES6+)
- Fetch API for AJAX requests

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- Composer (optional, for dependencies)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd plantpulse
   ```

2. **Database Setup**
   - Create a MySQL database named `plantpulse`
   - Import the database schema:
     ```bash
     mysql -u root -p plantpulse < database.sql
     ```

3. **Backend Configuration**
   - Copy `.env.example` to `.env`:
     ```bash
     cd backend
     copy .env.example .env
     ```
   - Update `.env` with your database credentials and settings

4. **File Permissions**
   - Set write permissions for upload directories:
     ```bash
     chmod 755 backend/uploads
     chmod 755 backend/uploads/plants
     chmod 755 backend/uploads/payment-proofs
     ```

5. **Web Server Configuration**
   
   **For Apache:**
   - Ensure `mod_rewrite` is enabled
   - Point document root to project directory
   - `.htaccess` file is already configured

   **For XAMPP/WAMP:**
   - Place project in `htdocs` folder
   - Access via `http://localhost/plantpulse`

6. **Access the Application**
   - Frontend: `http://localhost/plantpulse/frontend/pages/index.html`
   - API: `http://localhost/plantpulse/backend/api/`

## Default Admin Credentials

- **Email:** rutikmahamulkar74@gmail.com
- **Password:** Pass@123

**Important:** Change the admin password after first login!

## API Documentation

### Authentication Endpoints

#### Register
```
POST /api/auth/register
Body: {
  "username": "string",
  "email": "string",
  "password": "string"
}
```

#### Login
```
POST /api/auth/login
Body: {
  "email": "string",
  "password": "string"
}
```

#### Get Current User
```
GET /api/auth/me
Headers: Authorization: Bearer <token>
```

### Plants Endpoints

#### Get All Plants
```
GET /api/plants
Query params: ?category=1&search=rose&min_price=100&max_price=500
```

#### Get Plant by ID
```
GET /api/plants/{id}
```

#### Create Plant (Admin)
```
POST /api/plants
Headers: Authorization: Bearer <token>
Body: {
  "plant_name": "string",
  "category_id": "number",
  "price": "number",
  "quantity": "number",
  ...
}
```

### Cart Endpoints

#### Get Cart
```
GET /api/cart
Headers: Authorization: Bearer <token>
```

#### Add to Cart
```
POST /api/cart
Headers: Authorization: Bearer <token>
Body: {
  "plant_id": "number",
  "quantity": "number",
  "size": "string"
}
```

### Orders Endpoints

#### Create Order
```
POST /api/orders
Headers: Authorization: Bearer <token>
Body: {
  "shipping_address": "string",
  "payment_method": "string",
  "items": [...]
}
```

#### Get User Orders
```
GET /api/orders
Headers: Authorization: Bearer <token>
```

## Project Structure

```
plantpulse/
├── backend/
│   ├── config/          # Configuration files
│   ├── controllers/     # Request handlers
│   ├── middleware/      # Authentication & authorization
│   ├── models/          # Database models
│   ├── services/        # Business logic services
│   ├── utils/           # Helper utilities
│   ├── templates/       # Email templates
│   ├── uploads/         # File uploads
│   └── index.php        # Entry point
├── frontend/
│   ├── assets/          # CSS, JS, images
│   ├── pages/           # HTML pages
│   └── components/      # Reusable components
├── database.sql         # Database schema
└── README.md
```

## Development

### Adding New Features

1. **Backend:**
   - Create controller in `backend/controllers/`
   - Add route in `backend/index.php`
   - Create model if needed in `backend/models/`

2. **Frontend:**
   - Create HTML page in `frontend/pages/`
   - Add styles in `frontend/assets/css/`
   - Add JavaScript in `frontend/assets/js/`

### Database Migrations

To add new tables or modify schema:
1. Update `database.sql`
2. Create migration script
3. Test on development database
4. Apply to production

## Security Best Practices

1. **Never commit `.env` file**
2. **Use prepared statements** for all database queries
3. **Validate and sanitize** all user inputs
4. **Use HTTPS** in production
5. **Keep JWT secret secure**
6. **Implement rate limiting** for API endpoints
7. **Regular security updates**

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check `.env` credentials
   - Ensure MySQL service is running
   - Verify database exists

2. **404 Errors on API Routes**
   - Check `.htaccess` configuration
   - Ensure `mod_rewrite` is enabled
   - Verify file permissions

3. **CORS Errors**
   - Update `FRONTEND_URL` in `.env`
   - Check CORS headers in `config.php`

4. **File Upload Errors**
   - Check upload directory permissions
   - Verify `UPLOAD_MAX_SIZE` setting
   - Check PHP `upload_max_filesize` setting

## Contributing

1. Fork the repository
2. Create feature branch
3. Commit changes
4. Push to branch
5. Create Pull Request

## License

This project is licensed under the MIT License.

## Support

For issues and questions:
- Create an issue on GitHub
- Email: support@plantpulse.com

## Roadmap

- [x] Payment gateway integration
- [x] **AI Plant Doctor feature** - Smart plant diagnosis system
- [x] Advanced analytics dashboard
- [ ] Mobile app development
- [ ] Inventory alerts system
- [ ] Customer loyalty program
- [ ] Multi-language support
- [ ] SMS notifications
- [ ] Social media integration

---

## 🩺 AI Plant Doctor Feature

### Overview
The AI Plant Doctor is an innovative feature that allows users to upload photos of their plants and receive instant diagnosis with treatment recommendations.

### Features
- **Smart Image Analysis** - Upload plant photos with instant preview
- **Intelligent Diagnosis** - Rule-based AI system analyzes symptoms
- **Treatment Recommendations** - Specific care instructions for identified issues
- **Prevention Tips** - Ongoing plant care guidance
- **Confidence Scoring** - Percentage-based diagnosis accuracy
- **Beautiful Interface** - Botanical-themed design with plant backgrounds

### How It Works
1. **Upload** - Users upload a clear photo of their plant
2. **Describe** - Users describe symptoms (yellowing, brown spots, wilting, etc.)
3. **Analyze** - AI system processes image and symptoms using diagnostic rules
4. **Diagnose** - System provides primary issue, treatments, and prevention tips
5. **Care** - Users receive ongoing plant care recommendations

### Diagnostic Capabilities
- **Yellow Leaves** → Overwatering/nutrient deficiency analysis
- **Brown Spots** → Fungal infection detection  
- **Wilting** → Soil moisture assessment
- **Pest Problems** → Insect infestation treatment
- **Growth Issues** → Light and nutrition recommendations
- **General Health** → Maintenance and care advice

### Technical Implementation
- **Backend**: PHP-based diagnosis controller with rule-based AI
- **Frontend**: Responsive HTML/CSS/JS with drag-and-drop upload
- **Database**: Plant diagnosis history storage
- **Design**: Botanical-themed backgrounds with plant patterns

### Access
- **Homepage**: Click "🩺 Plant Doctor" button
- **Navigation**: "Plant Doctor" link in main menu
- **Direct URL**: `/frontend/user/plant-doctor-basic.html`

---

**PlantPulse** - Growing Together 🌱
