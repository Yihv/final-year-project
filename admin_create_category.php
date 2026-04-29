<?php
require_once 'auth.php';
require_once 'includes/helpers.php';
requireRole('system_admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  header('Content-Type: application/json');

  if ($_POST['action'] === 'create') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if (empty($name)) {
      echo json_encode(['success' => false, 'message' => 'Category name is required']);
      exit;
    }

    if (strlen($name) < 3 || strlen($name) > 255) {
      echo json_encode(['success' => false, 'message' => 'Category name must be between 3 and 255 characters']);
      exit;
    }

    $checkStmt = $mysqli->prepare("SELECT id FROM categories WHERE name = ?");
    $checkStmt->bind_param("s", $name);
    $checkStmt->execute();
    $checkStmt->store_result();
    if ($checkStmt->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Category name already exists']);
      $checkStmt->close();
      exit;
    }
    $checkStmt->close();

    $stmt = $mysqli->prepare("INSERT INTO categories (name, description, created_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("ss", $name, $description);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Category created successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error creating category']);
    }
    $stmt->close();
    exit;
  }

  if ($_POST['action'] === 'update') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if (empty($name)) {
      echo json_encode(['success' => false, 'message' => 'Category name is required']);
      exit;
    }

    if (strlen($name) < 3 || strlen($name) > 255) {
      echo json_encode(['success' => false, 'message' => 'Category name must be between 3 and 255 characters']);
      exit;
    }

    $checkStmt = $mysqli->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
    $checkStmt->bind_param("si", $name, $id);
    $checkStmt->execute();
    $checkStmt->store_result();
    if ($checkStmt->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Category name already exists']);
      $checkStmt->close();
      exit;
    }
    $checkStmt->close();

    $stmt = $mysqli->prepare("UPDATE categories SET name = ?, description = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("ssi", $name, $description, $id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error updating category']);
    }
    $stmt->close();
    exit;
  }

  if ($_POST['action'] === 'delete') {
    $id = intval($_POST['id']);

    $stmt = $mysqli->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error deleting category']);
    }
    $stmt->close();
    exit;
  }
}

$categories = [];
$result = $mysqli->query("SELECT * FROM categories ORDER BY created_at DESC");
if ($result) {
  $categories = $result->fetch_all(MYSQLI_ASSOC);
}

require "./layouts/header.php";
require "./layouts/admin_sidebar.php";
?>
<main style="margin-top: 100px;">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="card shadow">
          <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Category Management</h4>
            <button class="btn btn-light btn-sm" onclick="openCreateModal()">
              <i class="fas fa-plus"></i> Add New Category
            </button>
          </div>
          <div class="card-body">
            <!-- Success/Error Alert -->
            <div id="alertContainer"></div>

            <!-- Categories Table -->
            <div class="table-responsive">
              <table class="table table-striped table-hover">
                <thead class="table-dark">
                  <tr>
                    <th width="5%">#</th>
                    <th width="20%">Name</th>
                    <th width="45%">Description</th>
                    <th width="15%">Created</th>
                    <th width="15%">Actions</th>
                  </tr>
                </thead>
                <tbody id="categoryTableBody">
                  <?php if (empty($categories)): ?>
                    <tr>
                      <td colspan="5" class="text-center text-muted">No categories found</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($categories as $index => $category): ?>
                      <tr id="category-<?= $category['id'] ?>">
                        <td><?= $index + 1 ?></td>
                        <td><strong><?= e($category['name']) ?></strong></td>
                        <td><?= e($category['description']) ?></td>
                        <td><?= date('M d, Y', strtotime($category['created_at'])) ?></td>
                        <td>
                          <button class="btn btn-sm btn-warning" onclick="editCategory(<?= $category['id'] ?>, <?= e(json_encode($category['name']), ENT_QUOTES) ?>, <?= e(json_encode($category['description']), ENT_QUOTES) ?>)">
                            <i class="fas fa-edit"></i>
                          </button>
                          <button class="btn btn-sm btn-danger" onclick="deleteCategory(<?= $category['id'] ?>)">
                            <i class="fas fa-trash"></i>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <nav aria-label="Category pagination" class="mt-4">
              <ul class="pagination pagination-circle justify-content-center" id="categoryPagination">
              </ul>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Category Modal -->
  <div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="categoryModalLabel">Add New Category</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="categoryForm">
          <div class="modal-body">
            <input type="hidden" id="categoryId" name="id">
            <input type="hidden" id="formAction" name="action" value="create">

            <div class="mb-3">
              <label for="categoryName" class="form-label">Category Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="categoryName" name="name" />
              <div class="invalid-feedback" id="nameError"></div>
            </div>

            <div class="mb-3">
              <label for="categoryDescription" class="form-label">Description</label>
              <textarea class="form-control" id="categoryDescription" name="description" rows="3"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-mdb-ripple-init data-mdb-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="submitBtn">Save Category</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>

<script>
  function openCreateModal() {
    document.getElementById('categoryModalLabel').textContent = 'Add New Category';
    document.getElementById('categoryForm').reset();
    document.getElementById('categoryId').value = '';
    document.getElementById('formAction').value = 'create';
    document.getElementById('submitBtn').textContent = 'Save Category';
    document.getElementById('categoryName').classList.remove('is-invalid');
    document.getElementById('nameError').textContent = '';
    const modal = new mdb.Modal(document.getElementById('categoryModal'));
    modal.show();
  }

  function editCategory(id, name, description) {
    document.getElementById('categoryModalLabel').textContent = 'Edit Category';
    document.getElementById('categoryId').value = id;
    document.getElementById('categoryName').value = name;
    document.getElementById('categoryDescription').value = description;
    document.getElementById('formAction').value = 'update';
    document.getElementById('submitBtn').textContent = 'Update Category';
    document.getElementById('categoryName').classList.remove('is-invalid');
    document.getElementById('nameError').textContent = '';

    const modal = new mdb.Modal(document.getElementById('categoryModal'));
    modal.show();
  }

  document.getElementById('categoryForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';

    fetch(window.location.href, {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showAlert('success', data.message);
          mdb.Modal.getInstance(document.getElementById('categoryModal')).hide();
          setTimeout(() => location.reload(), 1000);
        } else {
          if (data.message.toLowerCase().includes('category name')) {
            document.getElementById('categoryName').classList.add('is-invalid');
            document.getElementById('nameError').textContent = data.message;
          } else {
            showAlert('danger', data.message);
          }
        }
      })
      .catch(error => {
        showAlert('danger', 'An error occurred. Please try again.');
      })
      .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = formData.get('action') === 'create' ? 'Save Category' : 'Update Category';
      });
  });

  function deleteCategory(id) {
    if (!confirm('Are you sure you want to delete this category?')) {
      return;
    }

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    fetch(window.location.href, {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showAlert('success', data.message);
          document.getElementById('category-' + id).remove();
        } else {
          showAlert('danger', data.message);
        }
      })
      .catch(error => {
        showAlert('danger', 'An error occurred. Please try again.');
      });
  }

  function showAlert(type, message) {
    const alertContainer = document.getElementById('alertContainer');
    const alert = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    alertContainer.innerHTML = alert;

    setTimeout(() => {
      alertContainer.innerHTML = '';
    }, 5000);
  }

  let currentPage = 1;
  const itemsPerPage = 10;
  let allRows = [];

  function initPagination() {
    const tbody = document.getElementById('categoryTableBody');
    allRows = Array.from(tbody.querySelectorAll('tr')).filter(row => !row.querySelector('td[colspan]'));

    if (allRows.length === 0) {
      document.getElementById('categoryPagination').style.display = 'none';
      return;
    }

    renderPage(1);
    renderPagination();
  }

  function renderPage(page) {
    currentPage = page;
    const start = (page - 1) * itemsPerPage;
    const end = start + itemsPerPage;

    const tbody = document.getElementById('categoryTableBody');
    tbody.innerHTML = '';

    const pageRows = allRows.slice(start, end);

    if (pageRows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No categories found</td></tr>';
      return;
    }

    pageRows.forEach((row, index) => {
      const newRow = row.cloneNode(true);
      newRow.querySelector('td:first-child').textContent = start + index + 1;
      tbody.appendChild(newRow);
    });
  }

  function renderPagination() {
    const totalPages = Math.ceil(allRows.length / itemsPerPage);
    const pagination = document.getElementById('categoryPagination');

    if (totalPages <= 1) {
      pagination.style.display = 'none';
      return;
    }

    pagination.style.display = 'flex';
    pagination.innerHTML = '';

    const prevLi = document.createElement('li');
    prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
    prevLi.innerHTML = `<a class="page-link" href="#" onclick="changePage(${currentPage - 1}); return false;">Previous</a>`;
    pagination.appendChild(prevLi);

    for (let i = 1; i <= totalPages; i++) {
      if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
        const li = document.createElement('li');
        li.className = `page-item ${i === currentPage ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#" onclick="changePage(${i}); return false;">${i}</a>`;
        pagination.appendChild(li);
      } else if (i === currentPage - 3 || i === currentPage + 3) {
        const li = document.createElement('li');
        li.className = 'page-item disabled';
        li.innerHTML = '<a class="page-link" href="#">...</a>';
        pagination.appendChild(li);
      }
    }

    const nextLi = document.createElement('li');
    nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
    nextLi.innerHTML = `<a class="page-link" href="#" onclick="changePage(${currentPage + 1}); return false;">Next</a>`;
    pagination.appendChild(nextLi);
  }

  function changePage(page) {
    const totalPages = Math.ceil(allRows.length / itemsPerPage);
    if (page < 1 || page > totalPages) return;
    renderPage(page);
    renderPagination();
  }

  document.addEventListener('DOMContentLoaded', initPagination);
</script>

<?php
require "./layouts/footer.php";
?>