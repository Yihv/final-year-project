<?php
require_once 'auth.php';
require_once 'includes/helpers.php';
requireRole('system_admin');
// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  header('Content-Type: application/json');

  if ($_POST['action'] === 'create') {
    $city_id = intval($_POST['city_id']);
    $name = trim($_POST['name']);

    if (empty($name)) {
      echo json_encode(['success' => false, 'message' => 'Township name is required']);
      exit;
    }

    if ($city_id <= 0) {
      echo json_encode(['success' => false, 'message' => 'Please select a city']);
      exit;
    }

    if (strlen($name) < 2 || strlen($name) > 255) {
      echo json_encode(['success' => false, 'message' => 'Township name must be between 2 and 255 characters']);
      exit;
    }

    // Check for unique name within the same city
    $checkStmt = $mysqli->prepare("SELECT id FROM townships WHERE name = ? AND city_id = ?");
    $checkStmt->bind_param("si", $name, $city_id);
    $checkStmt->execute();
    $checkStmt->store_result();
    if ($checkStmt->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Township name already exists in this city']);
      $checkStmt->close();
      exit;
    }
    $checkStmt->close();

    $stmt = $mysqli->prepare("INSERT INTO townships (city_id, name, created_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $city_id, $name);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Township created successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error creating township']);
    }
    $stmt->close();
    exit;
  }

  if ($_POST['action'] === 'update') {
    $id = intval($_POST['id']);
    $city_id = intval($_POST['city_id']);
    $name = trim($_POST['name']);

    if (empty($name)) {
      echo json_encode(['success' => false, 'message' => 'Township name is required']);
      exit;
    }

    if ($city_id <= 0) {
      echo json_encode(['success' => false, 'message' => 'Please select a city']);
      exit;
    }

    if (strlen($name) < 2 || strlen($name) > 255) {
      echo json_encode(['success' => false, 'message' => 'Township name must be between 2 and 255 characters']);
      exit;
    }

    $checkStmt = $mysqli->prepare("SELECT id FROM townships WHERE name = ? AND city_id = ? AND id != ?");
    $checkStmt->bind_param("sii", $name, $city_id, $id);
    $checkStmt->execute();
    $checkStmt->store_result();
    if ($checkStmt->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Township name already exists in this city']);
      $checkStmt->close();
      exit;
    }
    $checkStmt->close();

    $stmt = $mysqli->prepare("UPDATE townships SET city_id = ?, name = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("isi", $city_id, $name, $id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Township updated successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error updating township']);
    }
    $stmt->close();
    exit;
  }

  if ($_POST['action'] === 'delete') {
    $id = intval($_POST['id']);

    $stmt = $mysqli->prepare("DELETE FROM townships WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Township deleted successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error deleting township']);
    }
    $stmt->close();
    exit;
  }
}

// Fetch all townships with city names
$townships = [];
$result = $mysqli->query("SELECT t.*, c.name as city_name FROM townships t 
                          LEFT JOIN cities c ON t.city_id = c.id 
                          ORDER BY t.created_at DESC, c.name, t.name");
if ($result) {
  $townships = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch all cities for dropdown
$cities = [];
$citiesResult = $mysqli->query("SELECT id, name FROM cities ORDER BY name");
if ($citiesResult) {
  $cities = $citiesResult->fetch_all(MYSQLI_ASSOC);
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
            <h4 class="mb-0">Township Management</h4>
            <button class="btn btn-light btn-sm" onclick="openCreateModal()">
              <i class="fas fa-plus"></i> Add New Township
            </button>
          </div>
          <div class="card-body">
            <!-- Success/Error Alert -->
            <div id="alertContainer"></div>

            <!-- Townships Table -->
            <div class="table-responsive">
              <table class="table table-striped table-hover">
                <thead class="table-dark">
                  <tr>
                    <th width="5%">#</th>
                    <th width="30%">City</th>
                    <th width="40%">Township Name</th>
                    <th width="10%">Created</th>
                    <th width="15%">Actions</th>
                  </tr>
                </thead>
                <tbody id="townshipTableBody">
                  <?php if (empty($townships)): ?>
                    <tr>
                      <td colspan="5" class="text-center text-muted">No townships found</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($townships as $index => $township): ?>
                      <tr id="township-<?= $township['id'] ?>">
                        <td><?= $index + 1 ?></td>
                        <td><span class="badge text-white bg-info"><?= e($township['city_name']) ?></span></td>
                        <td><strong><?= e($township['name']) ?></strong></td>
                        <td><?= date('M d, Y', strtotime($township['created_at'])) ?></td>
                        <td>
                          <button class="btn btn-sm btn-warning" onclick="editTownship(<?= $township['id'] ?>, <?= $township['city_id'] ?>, <?= e(json_encode($township['name']), ENT_QUOTES) ?>)">
                            <i class="fas fa-edit"></i>
                          </button>
                          <button class="btn btn-sm btn-danger" onclick="deleteTownship(<?= $township['id'] ?>)">
                            <i class="fas fa-trash"></i>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <nav aria-label="Township pagination" class="mt-4">
              <ul class="pagination pagination-circle justify-content-center" id="townshipPagination">
                <!-- Pagination will be generated by JavaScript -->
              </ul>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Township Modal -->
  <div class="modal fade" id="townshipModal" tabindex="-1" aria-labelledby="townshipModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="townshipModalLabel">Add New Township</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="townshipForm">
          <div class="modal-body">
            <input type="hidden" id="townshipId" name="id">
            <input type="hidden" id="formAction" name="action" value="create">

            <div class="mb-3">
              <label for="citySelect" class="form-label">City <span class="text-danger">*</span></label>
              <select class="form-select" id="citySelect" name="city_id">
                <option value="">Select a city</option>
                <?php foreach ($cities as $city): ?>
                  <option value="<?= $city['id'] ?>"><?= e($city['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback" id="cityError"></div>
            </div>

            <div class="mb-3">
              <label for="townshipName" class="form-label">Township Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="townshipName" name="name" />
              <div class="invalid-feedback" id="nameError"></div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-mdb-ripple-init data-mdb-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="submitBtn">Save Township</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>

<script>
  // Open modal for creating new township
  function openCreateModal() {
    document.getElementById('townshipModalLabel').textContent = 'Add New Township';
    document.getElementById('townshipForm').reset();
    document.getElementById('townshipId').value = '';
    document.getElementById('formAction').value = 'create';
    document.getElementById('submitBtn').textContent = 'Save Township';

    // Clear errors
    document.getElementById('citySelect').classList.remove('is-invalid');
    document.getElementById('townshipName').classList.remove('is-invalid');
    document.getElementById('cityError').textContent = '';
    document.getElementById('nameError').textContent = '';

    const modal = new mdb.Modal(document.getElementById('townshipModal'));
    modal.show();
  }

  // Open modal for editing township
  function editTownship(id, cityId, name) {
    document.getElementById('townshipModalLabel').textContent = 'Edit Township';
    document.getElementById('townshipId').value = id;
    document.getElementById('citySelect').value = cityId;
    document.getElementById('townshipName').value = name;
    document.getElementById('formAction').value = 'update';
    document.getElementById('submitBtn').textContent = 'Update Township';

    // Clear errors
    document.getElementById('citySelect').classList.remove('is-invalid');
    document.getElementById('townshipName').classList.remove('is-invalid');
    document.getElementById('cityError').textContent = '';
    document.getElementById('nameError').textContent = '';

    const modal = new mdb.Modal(document.getElementById('townshipModal'));
    modal.show();
  }

  // Handle form submission
  document.getElementById('townshipForm').addEventListener('submit', function(e) {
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
          mdb.Modal.getInstance(document.getElementById('townshipModal')).hide();
          setTimeout(() => location.reload(), 1000);
        } else {
          if (data.message.toLowerCase().includes('township name')) {
            document.getElementById('townshipName').classList.add('is-invalid');
            document.getElementById('nameError').textContent = data.message;
          } else if (data.message.toLowerCase().includes('city')) {
            document.getElementById('citySelect').classList.add('is-invalid');
            document.getElementById('cityError').textContent = data.message;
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
        submitBtn.innerHTML = formData.get('action') === 'create' ? 'Save Township' : 'Update Township';
      });
  });

  // Delete township
  function deleteTownship(id) {
    if (!confirm('Are you sure you want to delete this township?')) {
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
          document.getElementById('township-' + id).remove();
        } else {
          showAlert('danger', data.message);
        }
      })
      .catch(error => {
        showAlert('danger', 'An error occurred. Please try again.');
      });
  }

  // Show alert message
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

  // Pagination functionality
  let currentPage = 1;
  const itemsPerPage = 10;
  let allRows = [];

  function initPagination() {
    const tbody = document.getElementById('townshipTableBody');
    allRows = Array.from(tbody.querySelectorAll('tr')).filter(row => !row.querySelector('td[colspan]'));

    if (allRows.length === 0) {
      document.getElementById('townshipPagination').style.display = 'none';
      return;
    }

    renderPage(1);
    renderPagination();
  }

  function renderPage(page) {
    currentPage = page;
    const start = (page - 1) * itemsPerPage;
    const end = start + itemsPerPage;

    const tbody = document.getElementById('townshipTableBody');
    tbody.innerHTML = '';

    const pageRows = allRows.slice(start, end);

    if (pageRows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No townships found</td></tr>';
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
    const pagination = document.getElementById('townshipPagination');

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