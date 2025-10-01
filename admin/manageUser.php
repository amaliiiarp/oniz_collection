<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../middleware/auth.php';
require_admin();

$users = $mysqli->query("SELECT id,public_id,name,email,role FROM users ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <title>Manage User</title>
    <link rel="stylesheet" href="../css/user.css">
</head>
<body>
  <div class="container">
        <h1>Manage User</h1>

        <div class="filters">
            <div class="filter-group">
                <label for="nameFilter">Name</label>
                <input type="text" id="nameFilter" placeholder="Enter Name User">
            </div>
            <div class="filter-group">
                <label for="emailFilter">Email</label>
                <input type="email" id="emailFilter" placeholder="Enter Email User">
            </div>
            <div class="filter-group">
                <label for="roleFilter">Role</label>
                <input type="text" id="roleFilter" placeholder="Enter Role User">
            </div>
        </div>

        <div class="clearfix">
            <button class="btn-add" onclick="addUser()">Add User</button>
        </div>

        <table id="userTable">
            <thead>
                <tr>
                    <th>ID User</th>
                    <th>Name User</th>
                    <th>Email User</th>
                    <th>Role User</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="userTableBody">
                <!-- Data will be inserted here -->
            </tbody>
        </table>
    </div>

    <script>
        // Sample user data
        let users = [
            { id: '1759225985222', name: 'John Doe', email: 'john.doe@example.com', role: 'Admin' },
            { id: '1759226001922', name: 'Jane Smith', email: 'jane.smith@example.com', role: 'User' },
            { id: '1759226015432', name: 'Bob Johnson', email: 'bob.johnson@example.com', role: 'Manager' },
            { id: '1759226028765', name: 'Alice Williams', email: 'alice.williams@example.com', role: 'User' },
            { id: '1759226042198', name: 'Charlie Brown', email: 'charlie.brown@example.com', role: 'Admin' },
            { id: '1759226055631', name: 'Diana Prince', email: 'diana.prince@example.com', role: 'Manager' },
            { id: '1759226069064', name: 'Ethan Hunt', email: 'ethan.hunt@example.com', role: 'User' },
            { id: '1759226082497', name: 'Fiona Green', email: 'fiona.green@example.com', role: 'Admin' }
        ];

        function getRoleBadgeClass(role) {
            const roleMap = {
                'Admin': 'role-admin',
                'User': 'role-user',
                'Manager': 'role-manager'
            };
            return roleMap[role] || 'role-user';
        }

        function renderUsers(usersToRender = users) {
            const tbody = document.getElementById('userTableBody');
            tbody.innerHTML = '';

            usersToRender.forEach(user => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td><span class="role-badge ${getRoleBadgeClass(user.role)}">${user.role}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-edit" onclick="editUser('${user.id}')">Edit</button>
                            <button class="btn-delete" onclick="deleteUser('${user.id}')">Delete</button>
                        </div>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        function editUser(userId) {
            alert(`Edit user: ${userId}`);
        }

        function deleteUser(userId) {
            if (confirm(`Are you sure you want to delete user ${userId}?`)) {
                users = users.filter(u => u.id !== userId);
                applyFilters();
            }
        }

        function addUser() {
            alert('Add new user functionality');
        }

        function applyFilters() {
            const nameFilter = document.getElementById('nameFilter').value.toLowerCase();
            const emailFilter = document.getElementById('emailFilter').value.toLowerCase();
            const roleFilter = document.getElementById('roleFilter').value.toLowerCase();

            let filtered = users.filter(user => {
                const matchName = user.name.toLowerCase().includes(nameFilter);
                const matchEmail = user.email.toLowerCase().includes(emailFilter);
                const matchRole = user.role.toLowerCase().includes(roleFilter);

                return matchName && matchEmail && matchRole;
            });

            renderUsers(filtered);
        }

        // Add event listeners for filters
        document.getElementById('nameFilter').addEventListener('input', applyFilters);
        document.getElementById('emailFilter').addEventListener('input', applyFilters);
        document.getElementById('roleFilter').addEventListener('input', applyFilters);

        // Initial render
        renderUsers();
    </script>
</body>
</html>
