# Micro2Media Project Management System - User Guide

## Table of Contents
1. [Introduction](#introduction)
2. [Getting Started](#getting-started)
3. [User Roles and Permissions](#user-roles-and-permissions)
4. [Dashboard Overview](#dashboard-overview)
5. [Task Management](#task-management)
6. [Task Relationships](#task-relationships)
7. [Version/Release Management](#versionrelease-management)
8. [Views and Navigation](#views-and-navigation)
9. [Best Practices](#best-practices)
10. [Troubleshooting](#troubleshooting)

---

## Introduction

The **Micro2Media Project Management System** is a comprehensive task and project tracking application designed to help teams organize, track, and deliver projects efficiently. The system supports multiple user roles, task hierarchies, version management, and relationship tracking between requirements and bugs.

### Key Features
- **Task Management**: Create and manage tasks with multiple types (Project, Requirement, Bug)
- **Kanban Board**: Visual drag-and-drop task management
- **Task Relationships**: Link requirements to bugs and track dependencies
- **Version/Release Management**: Organize tasks by releases and track version status
- **Dashboard Analytics**: Visual statistics and insights
- **Multi-Organization Support**: Separate data isolation for organizations
- **Role-Based Access**: Different permissions for Admin, Organization, and Member roles

---

## Getting Started

### Registration

1. Navigate to the login page
2. Click on "Sign Up" or "Create Account"
3. Fill in the registration form:
   - **Full Name**: Your display name
   - **Email**: Your email address (used for login)
   - **Password**: Minimum 6 characters
   - **Confirm Password**: Re-enter your password
   - **Account Type**: 
     - **Organization**: For organization owners/managers
     - **Member**: For team members (must select an organization)
4. If registering as a Member, select your organization from the dropdown
5. Click "Register"
6. You will be redirected to the login page

### Login

1. Enter your **email address** or **username**
   - You can use just the username part (e.g., "john") or full email (e.g., "john@micro2media.com")
2. Enter your **password**
3. Click "Login"
4. You will be redirected to the Dashboard

### Admin Access
- **Username**: `admin`
- **Password**: `ares34seli44`

---

## User Roles and Permissions

### Admin
- **Access**: Full system access to all organizations and data
- **Capabilities**:
  - View and manage all tasks across all organizations
  - Manage versions/releases
  - Access user management
  - No data restrictions

### Organization
- **Access**: Own organization's data only
- **Capabilities**:
  - Create and manage tasks for their organization
  - Manage versions/releases for their organization
  - View organization statistics
  - Create and manage members
  - Delete tasks (own organization only)

### Member
- **Access**: Organization's data (same as their organization)
- **Capabilities**:
  - Create and manage tasks
  - View organization statistics
  - Cannot delete tasks
  - Cannot manage users or versions

---

## Dashboard Overview

The Dashboard is your central hub for project insights and quick access to tasks.

### Main Sections

#### 1. Task Distribution Chart
- **Visual**: Doughnut chart showing task distribution by status (NEW, ONGOING, DONE)
- **Interaction**: Click on a segment to filter tasks by that status
- **Location**: Top left of dashboard

#### 2. Requirements Distribution Chart
- **Visual**: Doughnut chart showing requirements by status and substatus
- **Shows**: NEW, ONGOING (with substatuses: UNDER ANALYSIS, APPROVED, UNDER DEVELOPMENT, UNDER TESTING), DONE
- **Interaction**: Click on a segment to filter requirement tasks
- **Location**: Top right of dashboard

#### 3. Overdue Tasks Widget
- **Displays**: Tasks that are past their due date and not completed
- **Features**:
  - Sorted by priority (Critical → High → Medium → Low)
  - Shows priority badge and due date
  - Pagination for large lists (10 per page)
  - Click task title to view details
- **Location**: Bottom left of dashboard

#### 4. Tasks Statistics Section
Comprehensive statistics about your tasks:
- **Total Tasks**: Count of all tasks
- **Completion Rate**: Percentage of completed tasks
- **Overdue Tasks**: Count of overdue tasks
- **Assigned to Release**: Tasks with release assignments vs. backlog
- **Tasks by Type**: Breakdown of Requirements, Bugs, and Projects
- **Tasks by Priority**: Distribution across Critical, High, Medium, Low
- **Tasks by Status**: NEW, ONGOING, DONE counts
- **Tasks Overview**: Visual cards with counts

#### 5. Releases Statistics Section
Statistics about versions/releases:
- **Total Releases**: Count of all versions
- **Released**: Count of released versions
- **Unreleased**: Count of unreleased versions
- **Releases with Tasks**: Count of versions that have assigned tasks
- **Release Status**: Breakdown of tasks assigned vs. in backlog

---

## Task Management

### Task Types

The system supports three types of tasks:

1. **Project**
   - Top-level container for organizing requirements
   - Can link multiple requirements
   - Used for high-level project planning

2. **Requirement**
   - Represents a feature or functionality requirement
   - Can link multiple bugs
   - Can have substatus when ONGOING:
     - UNDER ANALYSIS
     - APPROVED
     - UNDER DEVELOPMENT
     - UNDER TESTING
   - Cannot be set to DONE if linked bugs are not all DONE

3. **Bug**
   - Represents a defect or issue
   - Must be linked to a parent requirement
   - Only one requirement per bug

### Creating a New Task

1. Click **"Create New Task"** button (available in Dashboard, Kanban, List views)
2. Fill in the task form:

   **Main Fields:**
   - **Title**: Task title (required)
   - **Description**: Detailed description
   
   **Properties (Right Sidebar):**
   - **Priority**: Low, Medium, High, Critical
   - **Task Type**: Project, Requirement, or Bug
   - **Status**: NEW, ONGOING, DONE
   - **Substatus**: (Only for Requirements with ONGOING status)
   - **Labels**: Comma-separated tags (e.g., "urgent, frontend, backend")
   - **Release**: Select from available versions (unreleased only)
   - **Due Date**: Set deadline

   **For Requirements:**
   - **Link Bugs**: Select unlinked bugs to link to this requirement
   
   - **For Bugs:**
   - **Parent Requirement**: Select the requirement this bug belongs to

3. Click **"Create Task"**
4. You'll be redirected to the task detail page

### Editing a Task

1. Click on any task from Kanban, List, or search results
2. Modify any fields
3. Click **"Save Changes"**

**Additional Features for Existing Tasks:**
- **Comments**: Add comments (visible to all users)
- **Attachments**: Upload files (max 5 files, 10MB each)
- **Task Relationships**: View linked requirements/bugs
- **Delete**: Available for Organization and Admin roles

### Task Statuses

- **NEW**: Task just created, not started
- **ONGOING**: Task in progress
  - Requirements can have substatus when ONGOING
- **DONE**: Task completed
  - Requirements cannot be DONE if linked bugs are not all DONE

### Task Priorities

- **Low**: Low priority tasks
- **Medium**: Standard priority (default)
- **High**: Important tasks
- **Critical**: Urgent, high-priority tasks

---

## Task Relationships

The Task Relationships view helps you manage connections between requirements and bugs.

### Accessing Task Relationships

- Navigate to **"Task Relationships"** from the sidebar menu
- Or click **"Manage in Task Relationships"** button from a requirement's detail page

### Features

#### Left Panel: Requirements Table
- **Displays**: All requirements with pagination (10 per page)
- **Columns**:
  - ID
  - Title (clickable to view details)
  - Status badge
  - Linked Bugs count
  - Actions (Manage button)
- **Search**: Use the search bar at the top to filter requirements
- **Pagination**: Navigate through pages if you have more than 10 requirements

#### Right Panel: Link Bugs
- **When a requirement is selected**:
  - Shows "Currently Linked Bugs" (if any)
  - Search box to filter available bugs
  - Multi-select dropdown showing only unlinked bugs
  - Real-time filtering as you type
- **To Link Bugs**:
  1. Click "Manage" on a requirement in the left table
  2. Use the search box to find specific bugs (by ID or title)
  3. Hold Ctrl/Cmd and click to select multiple bugs
  4. Click "Link Selected Bugs"
  5. Bugs will be linked to the requirement

#### Bottom Section: Requirements Overview
- **Linked Requirements (with Bugs)**: Shows all requirements that have bugs linked, with their bugs displayed below
- **Unlinked Requirements (No Bug)**: Shows requirements without any linked bugs
- **Visual Hierarchy**: Requirements are shown with their linked bugs indented below

### Rules

- **One Bug, One Requirement**: Each bug can only be linked to one requirement
- **Unlinked Bugs Only**: Only bugs without a parent requirement can be linked
- **Requirement → DONE**: A requirement cannot be set to DONE if any linked bug is not DONE

---

## Version/Release Management

### Creating a Version/Release

1. Navigate to **"Versions"** from the sidebar
2. Click **"Create New Version"**
3. Fill in:
   - **Name**: Version name (e.g., "v1.0", "Release 2024")
   - **Description**: Optional description
   - **Status**: Unreleased (default) or Released
4. Click **"Save"**

### Version Statuses

- **Unreleased**: Active version, tasks can be added/removed
- **Released**: Finalized version, tasks cannot be modified
- **Archived**: Archived versions (tasks moved to archived storage)

### Managing Tasks in a Version

1. Click on a version name or "View Tasks" button
2. **Version Detail Page** shows:
   - **Left**: Tasks currently in this version
   - **Right**: Available tasks (not in any version or in other unreleased versions)
3. **To Add Tasks**:
   - Drag and drop from right to left, OR
   - Click "Add to Version" button on a task
4. **To Remove Tasks**:
   - Drag and drop from left to right, OR
   - Click "Remove from Version" button
5. **Search**: Use search box to filter available tasks

### Important Rules

- **Released Versions**: Cannot add or remove tasks
- **Task Assignment**: Tasks can only be assigned to unreleased versions
- **Release Protection**: Once a version is released, its task assignments are locked

---

## Views and Navigation

### Available Views

#### 1. Dashboard
- **Path**: Main page after login
- **Purpose**: Overview, statistics, and quick access
- **Features**: Charts, overdue tasks, statistics

#### 2. Kanban Board
- **Path**: Sidebar → "Kanban"
- **Purpose**: Visual task management with drag-and-drop
- **Features**:
  - Three columns: NEW, ONGOING, DONE
  - Drag tasks between columns to change status
  - Filters: Search, Priority, Release, Labels, Overdue
  - Pagination per column (10 tasks per page)
  - Overdue tasks highlighted in red

#### 3. List View
- **Path**: Sidebar → "List"
- **Purpose**: Tabular view with sorting
- **Features**:
  - Sortable columns: Status, Priority, Release, Due Date
  - Filters: Search, Priority, Release
  - Click row to view task details
  - Pagination support

#### 4. Task Detail
- **Path**: Click any task
- **Purpose**: Create or edit tasks
- **Features**: Full task form, comments, attachments, relationships

#### 5. Task Relationships
- **Path**: Sidebar → "Task Relationships"
- **Purpose**: Manage requirement-bug links
- **Features**: Requirements table, bug linking, overview

#### 6. Task Type Views
- **Requirements**: Sidebar → "Requirements"
- **Bugs**: Sidebar → "Bugs"
- **Projects**: Sidebar → "Projects"
- **Purpose**: Filtered views by task type

#### 7. Versions
- **Path**: Sidebar → "Versions"
- **Purpose**: Manage releases/versions
- **Features**: Create, edit, release versions

#### 8. Version Detail
- **Path**: Click a version name
- **Purpose**: Manage tasks in a specific version
- **Features**: Add/remove tasks, search, pagination

#### 9. Backlog
- **Path**: Sidebar → "Backlog"
- **Purpose**: View tasks not assigned to any release
- **Features**: Filtered view of unassigned tasks

#### 10. Active Release
- **Path**: Sidebar → "Active Release"
- **Purpose**: View tasks in the currently active release
- **Features**: Focused view on active release tasks

### Navigation Tips

- **Sidebar Menu**: Always visible on the left
- **Breadcrumbs**: Use browser back button or click task titles to navigate
- **Quick Actions**: "Create New Task" button available in most views
- **Context Preservation**: Filters and pagination are preserved when navigating

---

## Best Practices

### Task Organization

1. **Use Projects for High-Level Planning**
   - Create a Project for each major initiative
   - Link related Requirements to the Project

2. **Break Down Requirements**
   - Create detailed Requirements for each feature
   - Use clear, descriptive titles
   - Add comprehensive descriptions

3. **Link Bugs to Requirements**
   - Always link bugs to their related requirement
   - This ensures requirement completion validation works correctly

4. **Use Labels Effectively**
   - Tag tasks with relevant labels (e.g., "frontend", "backend", "urgent")
   - Use consistent labeling conventions
   - Separate multiple labels with commas

5. **Set Realistic Due Dates**
   - Use due dates to track deadlines
   - Monitor overdue tasks from Dashboard

### Version Management

1. **Plan Releases Early**
   - Create versions before development starts
   - Assign tasks to versions as you plan

2. **Keep Versions Unreleased During Development**
   - Only mark as Released when completely finished
   - Released versions cannot be modified

3. **Use Descriptive Version Names**
   - Follow a consistent naming convention (e.g., "v1.0", "v1.1", "Release 2024-Q1")

### Task Status Workflow

1. **Start with NEW**
   - All new tasks begin as NEW

2. **Move to ONGOING**
   - When work begins, change status to ONGOING
   - For Requirements, select appropriate substatus

3. **Complete as DONE**
   - Mark as DONE when finished
   - System prevents Requirements from being DONE if bugs aren't resolved

### Comments and Collaboration

1. **Use Comments for Updates**
   - Add comments when making significant changes
   - Comments are visible to all team members
   - Include timestamps automatically

2. **Attach Relevant Files**
   - Upload screenshots, documents, or other relevant files
   - Maximum 5 files per task
   - Maximum 10MB per file

---

## Troubleshooting

### Common Issues

#### Cannot Set Requirement to DONE
- **Problem**: Error message when trying to set requirement to DONE
- **Solution**: Ensure all linked bugs are set to DONE first
- **Check**: Go to Task Relationships and verify bug statuses

#### Cannot Add Task to Release
- **Problem**: Release option is disabled or not available
- **Solution**: The release may be marked as "Released"
- **Check**: Go to Versions page and verify release status

#### Search Not Working
- **Problem**: Search doesn't filter results
- **Solution**: 
  - Clear the search and try again
  - Check if you're using the correct search field (requirements vs. bugs)
  - For bug search, use the search box in the "Link Bugs" section

#### Cannot See Tasks
- **Problem**: Tasks not appearing in lists
- **Solution**: 
  - Check your user role (Organization/Member see only their organization's tasks)
  - Verify filters aren't hiding tasks
  - Check if tasks are assigned to a different release

#### Pagination Issues
- **Problem**: Can't see all tasks
- **Solution**: Use pagination controls at the bottom of tables
- **Note**: Each column in Kanban has its own pagination

### Getting Help

- **Check Task Relationships**: Verify links are correct
- **Review Filters**: Clear all filters to see all tasks
- **Check User Role**: Ensure you have appropriate permissions
- **Contact Admin**: For account or permission issues

---

## Keyboard Shortcuts and Tips

### Multi-Select Tips
- **Windows/Linux**: Hold `Ctrl` and click to select multiple items
- **Mac**: Hold `Cmd` and click to select multiple items
- Works in: Bug selection, Requirement linking

### Quick Navigation
- Click task titles to view details
- Click badges (status, priority) to filter
- Use browser back button to return to previous view
- Click chart segments to filter by that category

### Form Tips
- **Auto-save context**: Your current view is preserved when creating/editing tasks
- **Required fields**: Title is required for all tasks
- **Validation**: System prevents invalid operations (e.g., DONE requirement with open bugs)

---

## Data Organization

### How Data is Stored

- **Organization Isolation**: Each organization's data is stored separately
- **Task Files**: Tasks are stored in JSON files per organization
- **Version Files**: Versions are stored per organization
- **User Accounts**: Central user management with organization associations

### Data Backup

- All data is stored in the `data/` directory
- Organization-specific data in `data/organizations/[ORG_ID]/`
- Regular backups recommended for production use

---

## Version History

- **Current Version**: 2.2
- **Last Updated**: 2026-01-XX
- **System**: Micro2Media Project Management System

---

## Support

For technical support or feature requests, please contact your system administrator or the development team.

---

**End of User Guide**
