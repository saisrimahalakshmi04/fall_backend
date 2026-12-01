-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 19, 2026 at 04:53 AM
-- Server version: 10.4.24-MariaDB
-- PHP Version: 8.1.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fall`
--

-- --------------------------------------------------------

--
-- Table structure for table `dashboard_vitals`
--

CREATE TABLE `dashboard_vitals` (
  `id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `safety_status` varchar(50) DEFAULT 'Safe',
  `safety_headline` varchar(255) DEFAULT 'All is well at home.',
  `safety_subtext` text DEFAULT NULL,
  `monitoring_active` tinyint(1) DEFAULT 1,
  `connected_device` varchar(100) DEFAULT 'Smart Watch Series 9',
  `heart_rate` varchar(20) DEFAULT '72',
  `heart_rate_status` varchar(100) DEFAULT 'Within your usual range',
  `heart_rate_time` varchar(100) DEFAULT 'Just now',
  `blood_oxygen` varchar(20) DEFAULT '98',
  `blood_oxygen_status` varchar(100) DEFAULT 'Updated 1 min ago',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `dashboard_vitals`
--

INSERT INTO `dashboard_vitals` (`id`, `user_email`, `safety_status`, `safety_headline`, `safety_subtext`, `monitoring_active`, `connected_device`, `heart_rate`, `heart_rate_status`, `heart_rate_time`, `blood_oxygen`, `blood_oxygen_status`, `updated_at`) VALUES
(1, 'test@example.com', 'Safe', 'All is well at home.', 'Monitoring is active. Your care circle is connected and ready.', 1, 'Smart Watch Series 9', '72', 'Within your usual range', 'Just now', '98', 'Updated 1 min ago', '2026-11-17 08:56:12'),
(2, 'saisri@gmail.com', 'Emergency', 'Sai Sri: Possible fall in Living room!', 'Real-time AI pose detection captured incident INC-20261119-081206-775-988 at 8:12:06 AM.', 1, 'Smart Watch Series 9', '98', 'Within your usual range', 'Just now', '87', 'Updated 1 min ago', '2026-11-19 02:42:01'),
(26, 'eleanor.williams@email.com', 'Emergency', 'Sai Sri: Possible fall in Living room!', 'Real-time AI pose detection captured incident INC-20261118-133455 at 1:34:55 PM.', 1, 'Smart Watch Series 9', '98', 'Within your usual range', 'Just now', '87', 'Updated 1 min ago', '2026-11-19 02:41:37');

-- --------------------------------------------------------

--
-- Table structure for table `emergency_contacts`
--

CREATE TABLE `emergency_contacts` (
  `id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `contact_name` varchar(120) NOT NULL,
  `country_code` varchar(10) NOT NULL DEFAULT '+91',
  `phone_number` varchar(30) NOT NULL,
  `relationship` varchar(60) NOT NULL DEFAULT 'Family',
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `fcm_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `emergency_contacts`
--

INSERT INTO `emergency_contacts` (`id`, `user_email`, `contact_name`, `country_code`, `phone_number`, `relationship`, `is_primary`, `fcm_token`, `created_at`, `updated_at`) VALUES
(3, 'saisri@gmail.com', 'mom', '+91', '8637434099', 'Parent', 1, NULL, '2026-11-18 05:02:30', '2026-11-18 05:02:30'),
(4, 'saisri@gmail.com', 'dad', '+91', '9894439940', 'Parent', 0, NULL, '2026-11-18 05:02:58', '2026-11-18 05:02:58');

-- --------------------------------------------------------

--
-- Table structure for table `fall_records`
--

CREATE TABLE `fall_records` (
  `id` int(11) NOT NULL,
  `incident_id` varchar(50) NOT NULL DEFAULT '',
  `user_email` varchar(100) NOT NULL,
  `person_name` varchar(120) NOT NULL DEFAULT '',
  `event_time` varchar(100) NOT NULL,
  `location` varchar(100) NOT NULL,
  `status` varchar(50) DEFAULT 'Emergency',
  `details` text DEFAULT NULL,
  `photo_url` varchar(255) NOT NULL DEFAULT '',
  `video_url` varchar(255) NOT NULL DEFAULT '',
  `recording_start_time` varchar(60) NOT NULL DEFAULT '',
  `recording_end_time` varchar(60) NOT NULL DEFAULT '',
  `recording_status` varchar(40) NOT NULL DEFAULT 'UNAVAILABLE',
  `detection_result` varchar(120) NOT NULL DEFAULT '',
  `notification_status` varchar(120) NOT NULL DEFAULT '',
  `gps_location` varchar(255) NOT NULL DEFAULT '',
  `is_red_dot` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `fall_records`
--

INSERT INTO `fall_records` (`id`, `incident_id`, `user_email`, `person_name`, `event_time`, `location`, `status`, `details`, `photo_url`, `video_url`, `recording_start_time`, `recording_end_time`, `recording_status`, `detection_result`, `notification_status`, `gps_location`, `is_red_dot`, `created_at`) VALUES
(1, '', 'test@example.com', '', 'Today · 10:24 AM', 'Living room', 'Emergency', 'Possible fall detected by AI camera · Alert dispatched to care circle', '', '', '', '', 'UNAVAILABLE', '', '', '', 1, '2026-11-17 08:56:25'),
(2, '', 'test@example.com', '', '17 Oct · 2:16 PM', 'Hallway', 'Resolved', 'Unusual motion detected · Checked in by caregiver · No injury', '', '', '', '', 'UNAVAILABLE', '', '', '', 0, '2026-11-17 08:56:25'),
(3, '', 'test@example.com', '', '14 Oct · 9:08 AM', 'Bedroom', 'Dismissed', 'User sat down quickly · Dismissed manually', '', '', '', '', 'UNAVAILABLE', '', '', '', 0, '2026-11-17 08:56:25'),
(4, '', 'test@example.com', '', '8 Oct · 6:42 PM', 'Living room', 'Resolved', 'Family checked in · Safe and sound', '', '', '', '', 'UNAVAILABLE', '', '', '', 0, '2026-11-17 08:56:25'),
(5, '', 'saisri@gmail.com', '', 'Today · 10:24 AM', 'Living room', 'Emergency', 'Possible fall detected by AI camera · Alert dispatched to care circle', '', '', '', '', 'UNAVAILABLE', '', '', '', 1, '2026-11-17 09:13:31'),
(6, '', 'saisri@gmail.com', '', '17 Oct · 2:16 PM', 'Hallway', 'Resolved', 'Unusual motion detected · Checked in by caregiver · No injury', '', '', '', '', 'UNAVAILABLE', '', '', '', 0, '2026-11-17 09:13:31'),
(7, '', 'saisri@gmail.com', '', '14 Oct · 9:08 AM', 'Bedroom', 'Dismissed', 'User sat down quickly · Dismissed manually', '', '', '', '', 'UNAVAILABLE', '', '', '', 0, '2026-11-17 09:13:31'),
(9, '', 'saisri@gmail.com', '', 'Today · 2:44 PM', 'bed room', 'Emergency', 'SOS shared with care circle - AI Detection', '', '', '', '', 'UNAVAILABLE', '', '', '', 1, '2026-11-17 09:14:41'),
(10, '', 'saisri@gmail.com', '', 'Today · 12:29 PM', 'Hallway', 'Emergency', 'SOS shared with care circle - AI Detection', '', '', '', '', 'UNAVAILABLE', '', '', '', 1, '2026-11-18 06:59:47'),
(11, '', 'saisri@gmail.com', '', 'Today · 12:33 PM', 'Living room', 'Emergency', 'Detected by on-device AI Pose tracking (80% confidence)', '', '', '', '', 'UNAVAILABLE', '', '', '', 1, '2026-11-18 07:03:11'),
(12, '', 'saisri@gmail.com', '', 'Today · 12:35 PM', 'Living room', 'Emergency', 'Detected by on-device AI Pose tracking (79% confidence)', '', '', '', '', 'UNAVAILABLE', '', '', '', 1, '2026-11-18 07:05:09'),
(13, '', 'saisri@gmail.com', '', 'Today · 12:53 PM', 'Living room', 'Emergency', 'Detected by on-device AI Pose tracking (79% confidence)', '', '', '', '', 'UNAVAILABLE', '', '', '', 1, '2026-11-18 07:23:44'),
(14, '', 'saisri@gmail.com', '', 'Today · 1:05 PM', 'Living room', 'Emergency', 'Detected by on-device AI Pose tracking (84% confidence)', '', '', '', '', 'UNAVAILABLE', '', '', '', 1, '2026-11-18 07:35:27'),
(15, 'INC-20261118-132329', 'saisri@gmail.com', 'Sai Sri', '18 Nov 2026 · 1:23:29 PM', 'Living room', 'Emergency', 'Sai Sri · Possible Fall (AI Pose · 76% confidence · 75° tilt)', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-132329_photo.jpg', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-132329_video.mp4', '', '', 'UNAVAILABLE', 'Possible Fall (AI Pose · 76% confidence · 75° tilt)', 'Delivery failed (COOLDOWN)', 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 1, '2026-11-18 07:53:25'),
(17, 'INC-20261118-133214', 'saisri@gmail.com', 'Sai Sri', '18 Nov 2026 · 1:32:15 PM', 'Living room', 'Emergency', 'Sai Sri · Possible Fall (AI Pose · 91% confidence · 75° tilt)', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133214_photo.jpg', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133214_video.mp4', '', '', 'UNAVAILABLE', 'Possible Fall (AI Pose · 91% confidence · 75° tilt)', 'Not sent (notification gateway not configured)', 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 1, '2026-11-18 08:02:11'),
(18, 'INC-20261118-133340', 'saisri@gmail.com', 'Sai Sri', '18 Nov 2026 · 1:33:40 PM', 'Living room', 'Emergency', 'Sai Sri · Possible Fall (AI Pose · 94% confidence · 75° tilt)', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133340_photo.jpg', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133340_video.mp4', '', '', 'UNAVAILABLE', 'Possible Fall (AI Pose · 94% confidence · 75° tilt)', 'Not sent (notification gateway not configured)', 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 1, '2026-11-18 08:03:36'),
(19, 'INC-20261118-133455', 'saisri@gmail.com', 'Sai Sri', '18 Nov 2026 · 1:34:55 PM', 'Living room', 'Emergency', 'Sai Sri · Possible Fall (AI Pose · 89% confidence · 20° tilt)', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133455_photo.jpg', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133455_video.mp4', '', '', 'UNAVAILABLE', 'Possible Fall (AI Pose · 89% confidence · 20° tilt)', 'Not sent (notification gateway not configured)', 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 1, '2026-11-18 08:04:52'),
(20, 'INC-20261119-081206-775-988', 'saisri@gmail.com', 'Sai Sri', '19 Nov 2026 · 8:12:06 AM', 'Living room', 'Emergency', 'Sai Sri · Possible Fall (AI Pose · 95% confidence · 74° tilt)', 'https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/photo_INC-20261119-081206-775-988_5fc1bb817e.jpg', '', '19 Nov 2026 · 8:12:06 AM', '', 'RECORDING', 'Possible Fall (AI Pose · 95% confidence · 74° tilt)', 'Delivery failed (NETWORK_ERROR)', 'GPS: 13.02784, 80.01591 (https://maps.google.com/?q=13.027840,80.015909)', 1, '2026-11-19 02:42:02');

-- --------------------------------------------------------

--
-- Table structure for table `medications`
--

CREATE TABLE `medications` (
  `id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `name` varchar(150) NOT NULL,
  `dosage` varchar(100) NOT NULL,
  `tablet_count` varchar(50) NOT NULL DEFAULT '1 tablet',
  `scheduled_time` varchar(50) NOT NULL,
  `start_date` varchar(20) NOT NULL DEFAULT '',
  `end_date` varchar(20) NOT NULL DEFAULT '',
  `frequency` varchar(30) NOT NULL DEFAULT 'DAILY',
  `selected_days` varchar(50) NOT NULL DEFAULT '1,2,3,4,5,6,7',
  `instructions` varchar(255) DEFAULT '',
  `notes` text DEFAULT NULL,
  `reminder_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_taken` tinyint(1) DEFAULT 0,
  `taken_at` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `medications`
--

INSERT INTO `medications` (`id`, `user_email`, `name`, `dosage`, `tablet_count`, `scheduled_time`, `start_date`, `end_date`, `frequency`, `selected_days`, `instructions`, `notes`, `reminder_enabled`, `is_active`, `is_taken`, `taken_at`, `created_at`, `updated_at`) VALUES
(1, 'test@example.com', 'Vitamin D - 1,000 IU', '1 tablet with lunch', '1 tablet', '12:00 PM', '', '', 'DAILY', '1,2,3,4,5,6,7', 'Take with meal', NULL, 1, 1, 0, NULL, '2026-11-17 08:56:19', '2026-11-18 03:24:45'),
(2, 'test@example.com', 'Amlodipine - 5 mg', '1 tablet · Morning', '1 tablet', '8:00 AM', '', '', 'DAILY', '1,2,3,4,5,6,7', 'Blood pressure regulation', NULL, 1, 1, 1, '8:00 AM', '2026-11-17 08:56:19', '2026-11-18 03:24:45'),
(3, 'test@example.com', 'Vitamin B12 - 500 mcg', '1 tablet · Morning', '1 tablet', '9:00 AM', '', '', 'DAILY', '1,2,3,4,5,6,7', 'Daily supplement', NULL, 1, 1, 1, '9:00 AM', '2026-11-17 08:56:19', '2026-11-18 03:24:45'),
(4, 'saisri@gmail.com', 'Vitamin D - 1,000 IU', '1 tablet with lunch', '1 tablet', '12:00 PM', '', '', 'DAILY', '1,2,3,4,5,6,7', 'Take with meal', NULL, 1, 1, 1, '10:16 AM', '2026-11-17 09:13:29', '2026-11-18 03:24:45'),
(5, 'saisri@gmail.com', 'Amlodipine - 5 mg', '1 tablet · Morning', '1 tablet', '8:00 AM', '', '', 'DAILY', '1,2,3,4,5,6,7', 'Blood pressure regulation', NULL, 1, 1, 1, '8:00 AM', '2026-11-17 09:13:29', '2026-11-18 03:24:45'),
(6, 'saisri@gmail.com', 'Vitamin B12 - 500 mcg', '1 tablet · Morning', '1 tablet', '9:00 AM', '', '', 'DAILY', '1,2,3,4,5,6,7', 'Daily supplement', NULL, 1, 1, 1, '9:00 AM', '2026-11-17 09:13:29', '2026-11-18 03:24:45');

-- --------------------------------------------------------

--
-- Table structure for table `medication_dose_history`
--

CREATE TABLE `medication_dose_history` (
  `id` int(11) NOT NULL,
  `medication_id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `medication_name_snapshot` varchar(150) NOT NULL,
  `dosage_snapshot` varchar(100) NOT NULL,
  `tablet_count_snapshot` varchar(50) NOT NULL DEFAULT '1 tablet',
  `instructions_snapshot` varchar(255) DEFAULT '',
  `scheduled_time_snapshot` varchar(50) NOT NULL,
  `dose_date` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'PENDING',
  `actual_taken_time` varchar(60) DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `medication_reminder_prefs`
--

CREATE TABLE `medication_reminder_prefs` (
  `user_email` varchar(100) NOT NULL,
  `reminders_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `sound_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `medication_schedules`
--

CREATE TABLE `medication_schedules` (
  `id` int(11) NOT NULL,
  `medication_id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `scheduled_time` varchar(50) NOT NULL,
  `frequency` varchar(30) NOT NULL DEFAULT 'DAILY',
  `selected_days` varchar(50) NOT NULL DEFAULT '1,2,3,4,5,6,7',
  `start_date` varchar(20) NOT NULL DEFAULT '',
  `end_date` varchar(20) NOT NULL DEFAULT '',
  `reminder_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `time_text` varchar(50) NOT NULL,
  `tag_text` varchar(50) DEFAULT 'Emergency',
  `tag_type` varchar(50) DEFAULT 'EMERGENCY',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_email`, `title`, `description`, `time_text`, `tag_text`, `tag_type`, `is_read`, `created_at`) VALUES
(1, 'test@example.com', 'Possible fall detected', 'Living room · Event FD-1021. Please check in with care team.', '10:24 AM', 'Emergency', 'EMERGENCY', 0, '2026-11-17 08:56:36'),
(2, 'test@example.com', 'SOS shared with care circle', 'Alert delivered to emergency contacts.', '10:24 AM', 'Delivered', 'DELIVERED', 0, '2026-11-17 08:56:36'),
(3, 'test@example.com', 'Your weekly report is ready', 'Weekly summary of vitals and safety overview.', '9:00 AM', 'New', 'NEW_REPORT', 0, '2026-11-17 08:56:36'),
(4, 'test@example.com', 'Morning medication complete', 'Medications marked as taken.', '9:00 AM', 'Safe', 'SAFE', 1, '2026-11-17 08:56:36'),
(5, 'saisri@gmail.com', 'Possible fall detected', 'Living room · Event FD-1021. Please check in with care team.', '10:24 AM', 'Emergency', 'EMERGENCY', 1, '2026-11-17 09:13:31'),
(6, 'saisri@gmail.com', 'SOS shared with care circle', 'Alert delivered to emergency contacts.', '10:24 AM', 'Delivered', 'DELIVERED', 1, '2026-11-17 09:13:31'),
(7, 'saisri@gmail.com', 'Your weekly report is ready', 'Weekly summary of vitals and safety overview.', '9:00 AM', 'New', 'NEW_REPORT', 1, '2026-11-17 09:13:31'),
(8, 'saisri@gmail.com', 'Morning medication complete', 'Medications marked as taken.', '9:00 AM', 'Safe', 'SAFE', 1, '2026-11-17 09:13:31'),
(9, 'saisri@gmail.com', 'Possible fall detected in Living room', 'AI Camera detected unusual impact at 2:44 PM. Care circle notified.', '2:44 PM', 'Emergency', 'EMERGENCY', 1, '2026-11-17 09:14:42'),
(10, 'saisri@gmail.com', 'Possible fall detected in Hallway', 'AI Camera detected unusual impact at 12:29 PM. Care circle notified.', '12:29 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 06:59:48'),
(11, 'saisri@gmail.com', 'Possible fall detected in Living room', 'On-device AI pose tracking detected a sudden fall pattern at 12:33 PM.', '12:33 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 07:03:11'),
(12, 'saisri@gmail.com', 'Possible fall detected in Living room', 'On-device AI pose tracking detected a sudden fall pattern at 12:35 PM.', '12:35 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 07:05:09'),
(13, 'saisri@gmail.com', 'Possible fall detected in Living room', 'On-device AI pose tracking detected a sudden fall pattern at 12:53 PM.', '12:53 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 07:23:45'),
(14, 'saisri@gmail.com', 'Possible fall detected in Living room', 'On-device AI pose tracking detected a sudden fall pattern at 1:05 PM.', '1:05 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 07:35:27'),
(15, 'saisri@gmail.com', 'Possible fall detected for Sai Sri (Living room)', 'Incident INC-20261118-132329 detected at 1:23:29 PM by on-device AI pose tracking.', '1:23:29 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 07:53:26'),
(16, 'saisri@gmail.com', 'Possible fall detected for Sai Sri (Living room)', 'Incident INC-20261118-133214 detected at 1:32:15 PM by on-device AI pose tracking.', '1:32:15 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 08:02:11'),
(17, 'saisri@gmail.com', 'Possible fall detected for Sai Sri (Living room)', 'Incident INC-20261118-133340 detected at 1:33:40 PM by on-device AI pose tracking.', '1:33:40 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 08:03:37'),
(18, 'saisri@gmail.com', 'Possible fall detected for Sai Sri (Living room)', 'Incident INC-20261118-133455 detected at 1:34:55 PM by on-device AI pose tracking.', '1:34:55 PM', 'Emergency', 'EMERGENCY', 0, '2026-11-18 08:04:53'),
(19, 'saisri@gmail.com', 'Possible fall detected for Sai Sri (Living room)', 'Incident INC-20261119-081206-775-988 detected at 8:12:06 AM by on-device AI pose tracking.', '8:12:06 AM', 'Emergency', 'EMERGENCY', 0, '2026-11-19 02:42:03');

-- --------------------------------------------------------

--
-- Table structure for table `sos_alerts`
--

CREATE TABLE `sos_alerts` (
  `id` int(11) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `user_name` varchar(120) NOT NULL,
  `message` text NOT NULL,
  `latitude` double DEFAULT NULL,
  `longitude` double DEFAULT NULL,
  `location_text` varchar(255) NOT NULL DEFAULT 'Location unavailable',
  `total_contacts` int(11) NOT NULL DEFAULT 0,
  `delivered_count` int(11) NOT NULL DEFAULT 0,
  `failed_count` int(11) NOT NULL DEFAULT 0,
  `delivery_status` varchar(30) NOT NULL DEFAULT 'FAILED',
  `provider_summary` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `sos_alerts`
--

INSERT INTO `sos_alerts` (`id`, `user_email`, `user_name`, `message`, `latitude`, `longitude`, `location_text`, `total_contacts`, `delivered_count`, `failed_count`, `delivery_status`, `provider_summary`, `created_at`) VALUES
(2, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nEmergency SOS triggered! I need immediate assistance.\nTime: 2026-11-18 06:03:29 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 05:03:29'),
(3, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nEmergency SOS triggered! I need immediate assistance.\nTime: 2026-11-18 06:04:16 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 05:04:16'),
(4, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nEmergency SOS triggered! I need immediate assistance.\nTime: 2026-11-18 08:23:59 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 07:23:59'),
(5, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nEmergency SOS triggered! I need immediate assistance.\nTime: 2026-11-18 08:36:06 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 07:36:06'),
(6, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nPossible fall detected for Sai Sri in Living room (Incident INC-20261118-132329).\nPhoto evidence: https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-132329_photo.jpg\nTime: 2026-11-18 08:53:55 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 07:53:55'),
(7, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nPossible fall detected for Sai Sri in Living room (Incident INC-20261118-133214).\nPhoto evidence: https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133214_photo.jpg\nTime: 2026-11-18 09:02:40 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 08:02:40'),
(8, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nPossible fall detected for Sai Sri in Living room (Incident INC-20261118-133214).\nPhoto evidence: https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133214_photo.jpg\nVideo evidence: https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133214_video.mp4\nTime: 2026-11-18 09:03:13 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 08:03:13'),
(9, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nPossible fall detected for Sai Sri in Living room (Incident INC-20261118-133340).\nPhoto evidence: https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133340_photo.jpg\nTime: 2026-11-18 09:04:05 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 08:04:05'),
(10, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nPossible fall detected for Sai Sri in Living room (Incident INC-20261118-133455).\nPhoto evidence: https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133455_photo.jpg\nTime: 2026-11-18 09:05:22 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 08:05:22'),
(11, 'saisri@gmail.com', 'Sai Sri', 'SOS EMERGENCY ALERT from Sai Sri!\nPossible fall detected for Sai Sri in Living room (Incident INC-20261118-133455).\nPhoto evidence: https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133455_photo.jpg\nVideo evidence: https://purchase-blurt-circling.ngrok-free.dev/fall_backend/uploads/incidents/5fc1bb817e3b_INC-20261118-133455_video.mp4\nTime: 2026-11-18 09:05:53 AM\nLocation: GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 13.02598403, 80.01713824, 'GPS: 13.02598, 80.01714 (https://maps.google.com/?q=13.025984,80.017138)', 2, 0, 2, 'NOT_CONFIGURED', 'Alert could not be sent: No SMS gateway (Twilio/Fast2SMS) or Firebase Cloud Messaging credentials are configured on the backend server. SOS event was saved to history.', '2026-11-18 08:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `sos_alert_deliveries`
--

CREATE TABLE `sos_alert_deliveries` (
  `id` int(11) NOT NULL,
  `sos_alert_id` int(11) NOT NULL,
  `contact_id` int(11) DEFAULT NULL,
  `contact_name` varchar(120) NOT NULL,
  `contact_phone` varchar(40) NOT NULL,
  `channel` varchar(20) NOT NULL DEFAULT 'NONE',
  `status` varchar(30) NOT NULL DEFAULT 'NOT_CONFIGURED',
  `provider_response` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `sos_alert_deliveries`
--

INSERT INTO `sos_alert_deliveries` (`id`, `sos_alert_id`, `contact_id`, `contact_name`, `contact_phone`, `channel`, `status`, `provider_response`, `created_at`) VALUES
(3, 2, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 05:03:29'),
(4, 2, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 05:03:29'),
(5, 3, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 05:04:16'),
(6, 3, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 05:04:16'),
(7, 4, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 07:23:59'),
(8, 4, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 07:23:59'),
(9, 5, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 07:36:06'),
(10, 5, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 07:36:06'),
(11, 6, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 07:53:55'),
(12, 6, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 07:53:55'),
(13, 7, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:02:40'),
(14, 7, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:02:40'),
(15, 8, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:03:13'),
(16, 8, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:03:13'),
(17, 9, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:04:05'),
(18, 9, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:04:05'),
(19, 10, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:05:22'),
(20, 10, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:05:22'),
(21, 11, 3, 'mom', '+918637434099', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:05:53'),
(22, 11, 4, 'dad', '+919894439940', 'NONE', 'NOT_CONFIGURED', 'No SMS gateway (Twilio or Fast2SMS) configured on backend', '2026-11-18 08:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `dob` varchar(50) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `home_address` text DEFAULT NULL,
  `profile_photo` text DEFAULT NULL,
  `height` double DEFAULT NULL,
  `weight` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `phone`, `password`, `created_at`, `dob`, `age`, `gender`, `home_address`, `profile_photo`, `height`, `weight`) VALUES
(1, 'Arul', 'arul@gmail.com', '9876543210', 'Arul@123', '2026-10-26 08:52:25', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 'Test User', 'testuser@gmail.com', '9876543210', '$2y$10$IRBAZ5F7D5Ri1ca.eSOzCOQbH1nDBJqjIkExg8N/Zd9tagarCExWa', '2026-11-16 04:21:57', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 'Sai Sri', 'saisri@gmail.com', '9789189940', '$2y$10$B2rL10NvaTU6iQwljQc7lecK3w4GN/mxgu8BpZowYQNhmq5d3rEj2', '2026-11-16 07:29:01', '14 Aug 1954', NULL, 'Woman', 'Saveetha College', 'file:///data/user/0/com.example.simats/files/user_profile_photo.jpg', NULL, NULL),
(4, 'sai sri', 'sai@gmail.com', '9876543210', '$2y$10$Q08wDkVIaG5m1vi1X7xLF.Rj04DM98fx3QqXKXIPbysIS/JLuUUK6', '2026-11-16 07:31:29', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users1`
--

CREATE TABLE `users1` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `dashboard_vitals`
--
ALTER TABLE `dashboard_vitals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_email` (`user_email`);

--
-- Indexes for table `emergency_contacts`
--
ALTER TABLE `emergency_contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ec_user_email` (`user_email`);

--
-- Indexes for table `fall_records`
--
ALTER TABLE `fall_records`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `medications`
--
ALTER TABLE `medications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `medication_dose_history`
--
ALTER TABLE `medication_dose_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_med_date` (`user_email`,`medication_id`,`dose_date`),
  ADD KEY `idx_hist_user_date` (`user_email`,`dose_date`),
  ADD KEY `idx_hist_user_status` (`user_email`,`status`);

--
-- Indexes for table `medication_reminder_prefs`
--
ALTER TABLE `medication_reminder_prefs`
  ADD PRIMARY KEY (`user_email`);

--
-- Indexes for table `medication_schedules`
--
ALTER TABLE `medication_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_sched_med` (`medication_id`),
  ADD KEY `idx_sched_user` (`user_email`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sos_alerts`
--
ALTER TABLE `sos_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sos_user_created` (`user_email`,`created_at`);

--
-- Indexes for table `sos_alert_deliveries`
--
ALTER TABLE `sos_alert_deliveries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sad_alert_id` (`sos_alert_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `users1`
--
ALTER TABLE `users1`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `dashboard_vitals`
--
ALTER TABLE `dashboard_vitals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=139;

--
-- AUTO_INCREMENT for table `emergency_contacts`
--
ALTER TABLE `emergency_contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `fall_records`
--
ALTER TABLE `fall_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `medications`
--
ALTER TABLE `medications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `medication_dose_history`
--
ALTER TABLE `medication_dose_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `medication_schedules`
--
ALTER TABLE `medication_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `sos_alerts`
--
ALTER TABLE `sos_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `sos_alert_deliveries`
--
ALTER TABLE `sos_alert_deliveries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users1`
--
ALTER TABLE `users1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
