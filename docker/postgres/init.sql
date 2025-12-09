-- PostgreSQL initialization script for Ferry Ticketing

-- Create extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- Grant privileges
GRANT ALL PRIVILEGES ON DATABASE ferry_ticketing TO ferry;

-- Create schema (optional, using public by default)
-- CREATE SCHEMA IF NOT EXISTS app;
