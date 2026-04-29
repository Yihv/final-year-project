<?php
require_once 'auth.php';
require_once 'includes/helpers.php';
requireRole('system_admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  header('Content-Type: application/json');

  if ($_POST['action'] === 'create') {
    $name = trim($_POST['name']);

    if (empty($name)) {
      echo json_encode(['success' => false, 'message' => 'Amenity name is required']);
      exit;
    }

    if (strlen($name) < 2 || strlen($name) > 255) {
      echo json_encode(['success' => false, 'message' => 'Amenity name must be between 2 and 255 characters']);
      exit;
    }

    $checkStmt = $mysqli->prepare("SELECT id FROM amenities WHERE name = ?");
    $checkStmt->bind_param("s", $name);
    $checkStmt->execute();
    $checkStmt->store_result();
    if ($checkStmt->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Amenity name already exists']);
      $checkStmt->close();
      exit;
    }
    $checkStmt->close();

    $stmt = $mysqli->prepare("INSERT INTO amenities (name, created_at) VALUES (?, NOW())");
    $stmt->bind_param("s", $name);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Amenity created successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error creating amenity']);
    }
    $stmt->close();
    exit;
  }

  if ($_POST['action'] === 'update') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);

    if (empty($name)) {
      echo json_encode(['success' => false, 'message' => 'Amenity name is required']);
      exit;
    }

    if (strlen($name) < 2 || strlen($name) > 255) {
      echo json_encode(['success' => false, 'message' => 'Amenity name must be between 2 and 255 characters']);
      exit;
    }

    $checkStmt = $mysqli->prepare("SELECT id FROM amenities WHERE name = ? AND id != ?");
    $checkStmt->bind_param("si", $name, $id);
    $checkStmt->execute();
    $checkStmt->store_result();
    if ($checkStmt->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Amenity name already exists']);
      $checkStmt->close();
      exit;
    }
    $checkStmt->close();

    $stmt = $mysqli->prepare("UPDATE amenities SET name = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $name, $id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Amenity updated successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error updating amenity']);
    }
    $stmt->close();
    exit;
  }

  if ($_POST['action'] === 'delete') {
    $id = intval($_POST['id']);

    $stmt = $mysqli->prepare("DELETE FROM amenities WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Amenity deleted successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error deleting amenity']);
    }
    $stmt->close();
    exit;
  }
}

$amenities = [];
$result = $mysqli->query("SELECT * FROM amenities ORDER BY created_at DESC");
if ($result) {
  $amenities = $result->fetch_all(MYSQLI_ASSOC);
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
            <h4 class="mb-0">Amenity Management</h4>
            <button class="btn btn-light btn-sm" onclick="openCreateModal()">
              <i class="fas fa-plus"></i> Add New Amenity
            </button>
          </div>
          <div class="card-body">
            <!-- Success/Error Alert -->
            <div id="alertContainer"></div>

            <!-- Amenities Table -->
            <div class="table-responsive">
              <table class="table table-striped table-hover">
                <thead class="table-dark">
                  <tr>
                    <th width="10%">#</th>
                    <th width="60%">Name</th>
                    <th width="15%">Created</th>
                    <th width="15%">Actions</th>
                  </tr>
                </thead>
                <tbody id="amenityTableBody">
                  <?php if (empty($amenities)): ?>
                    <tr>
                      <td colspan="4" class="text-center text-muted">No amenities found</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($amenities as $index => $amenity): ?>
                      <tr id="amenity-<?= $amenity['id'] ?>">
                        <td><?= $index + 1 ?></td>
                        <td><strong><?= e($amenity['name']) ?></strong></td>
                        <td><?= date('M d, Y', strtotime($amenity['created_at'])) ?></td>
                        <td>
                          <button class="btn btn-sm btn-warning" onclick="editAmenity(<?= $amenity['id'] ?>, <?= e(json_encode($amenity['name']), ENT_QUOTES) ?>)">
                            <i class="fas fa-edit"></i>
                          </button>
                          <button class="btn btn-sm btn-danger" onclick="deleteAmenity(<?= $amenity['id'] ?>)">
                            <i class="fas fa-trash"></i>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <nav aria-label="Amenity pagination" class="mt-4">
              <ul class="pagination pagination-circle justify-content-center" id="amenityPagination">
              </ul>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Amenity Modal -->
  <div class="modal fade" id="amenityModal" tabindex="-1" aria-labelledby="amenityModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="amenityModalLabel">Add New Amenity</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="amenityForm">
          <div class="modal-body">
            <input type="hidden" id="amenityId" name="id">
            <input type="hidden" id="formAction" name="action" value="create">

            <div class="mb-3">
              <label for="amenityName" class="form-label">Amenity Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="amenityName" name="name" placeholder="e.g., WiFi, Parking, Air Conditioning" />
              <div class="invalid-feedback" id="nameError"></div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-mdb-ripple-init data-mdb-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="submitBtn">Save Amenity</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>

<script>
  function openCreateModal() {
    document.getElementById('amenityModalLabel').textContent = 'Add New Amenity';
    document.getElementById('amenityForm').reset();
    document.getElementById('amenityId').value = '';
    document.getElementById('formAction').value = 'create';
    document.getElementById('submitBtn').textContent = 'Save Amenity';
    document.getElementById('amenityName').classList.remove('is-invalid');
    document.getElementById('nameError').textContent = '';
    const modal = new mdb.Modal(document.getElementById('amenityModal'));
    modal.show();
  }

  function editAmenity(id, name) {
    document.getElementById('amenityModalLabel').textContent = 'Edit Amenity';
    document.getElementById('amenityId').value = id;
    document.getElementById('amenityName').value = name;
    document.getElementById('formAction').value = 'update';
    document.getElementById('submitBtn').textContent = 'Update Amenity';
    document.getElementById('amenityName').classList.remove('is-invalid');
    document.getElementById('nameError').textContent = '';
    const modal = new mdb.Modal(document.getElementById('amenityModal'));
    modal.show();
  }

  document.getElementById('amenityForm').addEventListener('submit', function(e) {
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
          mdb.Modal.getInstance(document.getElementById('amenityModal')).hide();
          setTimeout(() => location.reload(), 1000);
        } else {
          if (data.message.toLowerCase().includes('amenity name')) {
            document.getElementById('amenityName').classList.add('is-invalid');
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
        submitBtn.innerHTML = formData.get('action') === 'create' ? 'Save Amenity' : 'Update Amenity';
      });
  });

  function deleteAmenity(id) {
    if (!confirm('Are you sure you want to delete this amenity?')) {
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
          document.getElementById('amenity-' + id).remove();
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
    const tbody = document.getElementById('amenityTableBody');
    allRows = Array.from(tbody.querySelectorAll('tr')).filter(row => !row.querySelector('td[colspan]'));

    if (allRows.length === 0) {
      document.getElementById('amenityPagination').style.display = 'none';
      return;
    }

    renderPage(1);
    renderPagination();
  }

  function renderPage(page) {
    currentPage = page;
    const start = (page - 1) * itemsPerPage;
    const end = start + itemsPerPage;

    const tbody = document.getElementById('amenityTableBody');
    tbody.innerHTML = '';

    const pageRows = allRows.slice(start, end);

    if (pageRows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No amenities found</td></tr>';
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
    const pagination = document.getElementById('amenityPagination');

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