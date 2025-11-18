<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ env('APP_NAME') }}</title>
    <style>
        form .required label:after {
            content: " *";
            color: red;
            font-weight: bold;
        }

        .loading {
            background: lightgoldenrodyellow url('processing.gif') no-repeat center 65%;
            height: 80px;
            width: 100px;
            position: fixed;
            border-radius: 4px;
            left: 50%;
            top: 50%;
            margin: -40px 0 0 -50px;
            z-index: 2000;
            display: none;
        }
    </style>
    @vite('resources/js/app.js')
</head>

<body style="display: none;">
    <div class="loading"></div>
    <div class="modal fade" id="form_modal" tabindex="-1" aria-hidden="false" data-bs-keyboard="false"
        data-bs-backdrop="static" data-bs-focus="false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content"></div>
        </div>
    </div>
    <div class="fade modal" tabindex="-1" id="alert_modal" aria-hidden="false" data-bs-focus="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Alert</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Ok</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="fade modal" tabindex="-1" id="confirm-delete" aria-hidden="false" data-bs-focus="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure want to delete?</p>
                </div>
                <div class="modal-footer">
                    <form id="frm_delete" action="{{ url('/delete') }}" method="post"
                        style="padding-bottom: 0px;margin-bottom: 0px;">
                        @method('DELETE')
                        @csrf
                        <input type="hidden" name="delete_id" id="delete_id" />
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" data-bs-dismiss="modal">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <nav class="navbar navbar-expand-md navbar-dark fixed-top bg-success">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="{{ url('/') }}">Laravel Center</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse"
                aria-controls="navbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </nav>
    <main style="margin-top: 100px;" id="content">
        @include('customer.index')
    </main>
</body>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        document.body.style.display = "block";
        const formModal = document.getElementById("form_modal");
        const popupModal = new bootstrap.Modal(formModal);
        if (formModal) {
            formModal.addEventListener("shown.bs.modal", (event) => {
                const autoFocusElement = formModal.querySelector('input#name');
                autoFocusElement.focus();
                autoFocusElement.select();
            });
            formModal.addEventListener("hide.bs.modal", (event) => {
                document.activeElement?.blur();
            });

        }

        const deleteModal = document.getElementById("confirm-delete");
        if (deleteModal) {
            deleteModal.addEventListener("show.bs.modal", (event) => {
                const triggerElement = event.relatedTarget;
                const recordId = triggerElement?.dataset.recordId;

                if (recordId) {
                    const deleteInput = document.querySelector("input#delete_id");
                    if (deleteInput) {
                        deleteInput.value = recordId;
                    }
                }
            });
            deleteModal.addEventListener("hide.bs.modal", (event) => {
                document.activeElement?.blur();
            });
        }

        document.addEventListener("click", function(event) {
            if (event.target.matches("a.page-link")) {
                event.preventDefault();
                ajaxLoad(event.target.getAttribute("href"));
            }
        });

        document.addEventListener("submit", function(event) {
            if (event.target.matches("form#frm")) {
                event.preventDefault();
                document.querySelector(".loading").style.display = "block";

                const form = event.target;
                const formData = new FormData(form);
                const url = form.getAttribute("action");
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute(
                    "content");

                fetch(url, {
                        method: "POST",
                        headers: {
                            "X-CSRF-TOKEN": csrfToken
                        },
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        document.querySelectorAll(".is-invalid").forEach(el => el.classList.remove(
                            "is-invalid"));
                        document.querySelectorAll("span.invalid-feedback").forEach(el => el
                            .remove());

                        if (!data.success) {
                            for (let control in data.errors) {
                                const input = document.getElementById(control);
                                if (input) {
                                    input.classList.add("is-invalid");

                                    const errorSpan = document.createElement("span");
                                    errorSpan.className = "invalid-feedback";
                                    errorSpan.textContent = data.errors[control];

                                    input.parentNode.insertBefore(errorSpan, input.nextSibling);
                                }
                            }
                        } else {
                            ajaxLoad(data.redirect_url);
                            popupModal.hide();
                        }

                        document.querySelector(".loading").style.display = "none";
                    })
                    .catch(error => {
                        alert("Error: " + error);
                    });
            }

            if (event.target.matches("form#frm_delete")) {
                event.preventDefault();
                document.querySelector(".loading").style.display = "block";

                const form = event.target;
                const formData = new FormData(form);
                const url = form.getAttribute("action");
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute(
                    "content");

                fetch(url, {
                        method: "POST",
                        headers: {
                            "X-CSRF-TOKEN": csrfToken
                        },
                        body: formData
                    })
                    .then(response => response.text())
                    .then(data => {
                        document.getElementById("content").innerHTML = data;
                        document.querySelector(".loading").style.display = "none";
                    })
                    .catch(error => {
                        alert("Error: " + error);
                    });
            }

            if (event.target.matches("form#search_form")) {
                event.preventDefault();
                const form = event.target;
                const formData = new FormData(form);
                const queryString = new URLSearchParams(formData).toString();
                const url = form.getAttribute("action") + "?" + queryString;
                ajaxLoad(url);
            }
        });

        window.ajaxLoad = (url, disaplyArea = "content") => {
            document.querySelector(".loading").style.display = "block";

            fetch(url, {
                    method: "GET",
                })
                .then(response => response.text())
                .then(data => {
                    document.getElementById(disaplyArea).innerHTML = data;
                    document.querySelector(".loading").style.display = "none";
                })
                .catch(error => {
                    alert("Error: " + error);
                });
        };

        window.changeProfile = () => {
            document.getElementById('image').click();
        };

        window.validateFile = (inputElement, maxFileSize = 1, validFileExtension = [".jpg", ".jpeg", ".bmp",
            ".gif", ".png",
            ".webp"
        ]) => {
            let image = null;
            const files = inputElement.files;

            if (files && files.length > 0) {
                const alertModal = document.getElementById("alert_modal");
                const modal = new bootstrap.Modal(alertModal);
                const fileSizeMB = ((files[0].size / 1024) / 1024).toFixed(4);
                const fileName = files[0].name;

                if (fileSizeMB <= maxFileSize) {
                    let isValidExtension = false;
                    let fileExtension = '';
                    for (let ext of
                            validFileExtension) {
                        if (fileName.toLowerCase().endsWith(ext.toLowerCase())) {
                            isValidExtension = true;
                            fileExtension = ext;
                            break;
                        }
                    }
                    const baseName = fileName.substring(0, fileName.length -
                        fileExtension.length).trim();
                    const cleanedBaseName = baseName.replace(/[^a-zA-Z0-9-_\s]/g, '');
                    if (cleanedBaseName !== baseName) {
                        alertModal.querySelector('.modal-body p').textContent =
                            "Invalid filename. Filename only allows alphanumeric characters.";
                        modal.show();
                        inputElement.value = '';
                    } else if (isValidExtension) {
                        image = files[0];
                    } else {
                        alertModal.querySelector('.modal-body p').textContent = fileName +
                            " is invalid. Allowed extensions are: " + validFileExtension.join(", ");
                        modal.show();
                        inputElement.value = '';
                    }

                } else {
                    const maxSizeMsg = (maxFileSize < 1) ?
                        " Maximum file size is " + (maxFileSize * 1000).toString() + " KB." :
                        "Maximum file size is " +
                        maxFileSize.toString() + "MB.";
                    alertModal.querySelector('.modal-body p').textContent = maxSizeMsg;
                    modal.show();
                    inputElement.value = '';
                }
            }
            return image;
        };

        window.removeProfile = () => {
            document.getElementById('img_preview').setAttribute("src", "{{ url('./default.png') }}");
            document.getElementById('is_deleted_image').value = 1;
        };

        document.addEventListener('change', function(event) {
            if (event.target.matches("input[type='file'][name='image']")) {
                if (event.target.value !== '') {
                    const
                        selectedFile = validateFile(event.target, 1, [".jpg", ".jpeg", ".bmp", ".gif",
                            ".png",
                            ".webp"
                        ]);
                    if (selectedFile) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            document.getElementById('img_preview').setAttribute('src', e.target
                                .result);
                        }
                        reader.readAsDataURL(selectedFile);
                    }
                }
            }
        });

        window.ajaxPopup = function(url, show_loading = false) {
            if (show_loading) {
                document.querySelectorAll('.loading').forEach(el => el.style.display = 'block');
            }

            fetch(url, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => {
                    if (!response.ok) throw new Error('Failed to load modal content');
                    return response.text();
                })
                .then(data => {
                    const modalContent = formModal.querySelector('.modal-content');
                    if (modalContent) {
                        modalContent.innerHTML = data;
                    }

                    if (show_loading) {
                        document.querySelectorAll('.loading').forEach(el => el.style.display = 'none');
                    }
                    popupModal.show();
                })
                .catch(error => {
                    alert(error.message);
                });
        };
    });
</script>

</html>
