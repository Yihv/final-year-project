const API = {
  baseUrl: '',

  request: function (url, method = 'GET', data = null, isFormData = false) {
    const options = {
      url: this.baseUrl + url,
      method: method,
      dataType: 'json',
      beforeSend: function () {
        if (window.showLoading) window.showLoading();
      },
      complete: function () {
        if (window.hideLoading) window.hideLoading();
      }
    };

    if (data) {
      if (isFormData) {
        options.data = data;
        options.processData = false;
        options.contentType = false;
      } else {
        options.data = JSON.stringify(data);
        options.contentType = 'application/json';
      }
    }

    return $.ajax(options);
  },

  get: function (url, data = null) {
    return this.request(url, 'GET', data);
  },

  post: function (url, data = null, isFormData = false) {
    return this.request(url, 'POST', data, isFormData);
  },

  put: function (url, data = null, isFormData = false) {
    return this.request(url, 'PUT', data, isFormData);
  },

  delete: function (url) {
    return this.request(url, 'DELETE');
  },

  shopUpdates: {
    getAll: function (category = null, ownerId = null) {
      let url = 'api/shop_updates.php';
      const params = [];
      if (category) params.push('category=' + encodeURIComponent(category));
      if (ownerId) params.push('owner_id=' + encodeURIComponent(ownerId));
      if (params.length) url += '?' + params.join('&');
      return API.get(url);
    },

    create: function (content, imageFile = null) {
      const formData = new FormData();
      formData.append('content', content);
      if (imageFile) {
        formData.append('image', imageFile);
      }
      return API.post('api/shop_updates.php', formData, true);
    }
  },

  profile: {
    get: function () {
      return API.get('api/profile.php');
    },

    update: function (data, photoFile = null) {
      if (photoFile) {
        const formData = new FormData();
        Object.keys(data).forEach(key => {
          formData.append(key, data[key]);
        });
        formData.append('photo', photoFile);
        return API.post('api/profile.php', formData, true);
      } else {
        return API.put('api/profile.php', data);
      }
    }
  },

  shops: {
    getAll: function (category = null) {
      let url = 'api/shops.php';
      if (category) url += '?category=' + encodeURIComponent(category);
      return API.get(url);
    },

    getById: function (shopId) {
      return API.get('api/shops.php?shop_id=' + encodeURIComponent(shopId));
    }
  },

  categories: {
    getAll: function () {
      return API.get('api/categories.php');
    }
  },

  auth: {
    login: function (username, password) {
      return API.post('api/auth.php', { username, password });
    },

    logout: function () {
      return API.delete('api/auth.php');
    },

    check: function () {
      return API.get('api/auth.php');
    }
  }
};

function showAlert(message, type = 'success') {
  const alertClass = type === 'error' ? 'alert-danger' : 'alert-success';
  const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade in" role="alert" style="margin-top: 20px;">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            ${message}
        </div>
    `;
  $('.alert').remove();

  $('.alert-container, .card, .wrapper').first().prepend(alertHtml);

  setTimeout(function () {
    $('.alert').fadeOut(function () {
      $(this).remove();
    });
  }, 5000);
}

function handleApiError(xhr, textStatus, errorThrown) {
  let message = 'An error occurred';

  if (xhr.responseJSON && xhr.responseJSON.error) {
    message = xhr.responseJSON.error;
  } else if (xhr.status === 401) {
    message = 'Authentication required. Please login.';
    setTimeout(function () {
      window.location.href = 'login.php';
    }, 2000);
  } else if (xhr.status === 403) {
    message = 'You do not have permission to perform this action.';
  } else if (xhr.status === 404) {
    message = 'Resource not found.';
  } else if (xhr.status === 500) {
    message = 'Server error. Please try again later.';
  }

  showAlert(message, 'error');
}

