#!/bin/bash

# Stop and remove existing containers
docker-compose down

# Remove existing volumes to start fresh
docker volume rm web21finals_uploads_data 2>/dev/null || true

# Build and start all services
docker-compose up -d --build

# Wait for services to be ready
echo "Waiting for services to start..."
sleep 15

# Create uploads directory with proper permissions inside container
docker exec web21_finals_web mkdir -p /var/www/html/uploads/students
docker exec web21_finals_web chmod -R 777 /var/www/html/uploads

# Show running containers
docker-compose ps

echo ""
echo "🚀 Services are running!"
echo "📝 Web Application: http://localhost:8080"
echo "🗄️  phpMyAdmin: http://localhost:8081"
echo "🔌 MySQL: localhost:3306"
echo ""
echo "MySQL Credentials:"
echo "  Root Password: rootpassword"
echo "  Database: school_db"
echo "  User: web21_user"
echo "  Password: web21_password"
echo ""
echo "To stop all services: docker-compose down"
echo "To view logs: docker-compose logs -f"