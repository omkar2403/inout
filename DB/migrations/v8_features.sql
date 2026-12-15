-- In Out Management System - Phase 3 Feature Migration (v8)
-- Adds optional seat capacity per location for live occupancy tracking.

ALTER TABLE `loc`
  ADD COLUMN `max_capacity` INT NULL DEFAULT 100;
