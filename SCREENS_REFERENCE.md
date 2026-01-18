# Screen Reference Guide

This document provides a reference for all screens/modules in the Ecosystem Project application. Use these identifiers when requesting changes or reporting issues.

## Screen Identifiers

### M-1: Dashboard
**File:** `views/dashboard.php`  
**Description:** Main dashboard displaying task distribution chart and critical overdue tasks  
**Key Features:**
- Task distribution doughnut chart (clickable to filter by status)
- Critical overdue tasks widget with pagination
- Create New Task button

**Common Modifications:**
- Chart styling and data visualization
- Overdue task filtering logic
- Statistics display

---

### M-2: Kanban Board
**File:** `views/kanban.php`  
**Description:** Drag-and-drop Kanban board for task management  
**Key Features:**
- Three-column layout (NEW, ONGOING, DONE)
- Drag-and-drop to change task status
- Auto-submitting filters (search, priority, release/version)
- Overdue task highlighting
- Create New Task button

**Common Modifications:**
- Drag-and-drop functionality
- Filter logic and auto-submit behavior
- Column layout and styling
- Task card display

---

### M-3: Table List
**File:** `views/list.php`  
**Description:** Tabular view of all tasks with sorting and filtering  
**Key Features:**
- Sortable columns (Status, Priority, Version, Due Date)
- Auto-submitting filters (search, priority, release/version)
- Clickable rows to view task details
- Create New Task button

**Common Modifications:**
- Column sorting logic
- Filter implementation
- Table styling and layout
- Pagination (if added)

---

### M-4: Task Detail (Create/Edit)
**File:** `views/task_detail.php`  
**Description:** Form for creating new tasks or editing existing tasks  
**Key Features:**
- Create new tasks (when accessed without ID)
- Edit existing tasks (when accessed with ID)
- Task properties: Title, Description, Priority, Status, Release, Due Date
- Comments section (for existing tasks only)
- Returns to origin view after save

**Common Modifications:**
- Form fields and validation
- Task creation/update logic
- Comments functionality
- Field display and layout

---

### M-5: Login
**File:** `views/login.php`  
**Description:** User authentication screen  
**Key Features:**
- Username/password login form
- Error message display for invalid credentials

**Common Modifications:**
- Authentication logic
- Form styling
- Error handling

---

### M-6: User Management
**File:** `views/users.php`  
**Description:** User management interface displaying all users  
**Key Features:**
- User list table (User ID, Full Name, Role, Status)

**Common Modifications:**
- User CRUD operations
- Role management
- User status updates

---

### M-7: Versions Management
**File:** `views/versions.php`  
**Description:** Manage application versions/releases  
**Key Features:**
- Create new versions/releases
- Mark versions as released/unreleased
- View all versions with their status
- Delete versions
- Cannot add tasks to released versions
- Link to view tasks for each version

**Common Modifications:**
- Version CRUD operations
- Release status management
- Version validation logic

---

### M-8: Version Detail
**File:** `views/version_detail.php`  
**Description:** View and manage tasks for a specific version  
**Key Features:**
- View all tasks belonging to the version
- Add tasks to version via drag and drop or quick add button
- Remove tasks from version
- Search and filter available tasks
- Pagination for both version tasks and available tasks
- Cannot modify released versions

**Common Modifications:**
- Task assignment logic
- Drag and drop functionality
- Task filtering and search

---

## Usage Examples

When requesting changes, use the screen identifier:

- "In M-2, add a filter for assignee"
- "M-3 needs pagination for large task lists"
- "The chart in M-1 should show percentages"
- "M-4 form validation is missing for required fields"

## Related Files

- **Main Controller:** `index.php` - Handles routing and actions
- **Task Service:** `services/TaskService.php` - Business logic for tasks
- **Theme Wrapper:** `themes/startbootstrap-sb-admin-2-gh-pages/theme_wrapper.php` - Layout and navigation

---

**Last Updated:** 2026-01-XX  
**Version:** 1.0
