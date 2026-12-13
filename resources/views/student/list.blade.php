<x-layouts.app title="Students">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Students</h1>
            <p class="mt-1 text-sm text-gray-500">Search and manage the students enrolled at the institute.</p>
        </div>
        <a href="{{ route('students.create') }}"
           class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
            Add Student
        </a>
    </div>

    <div class="mb-4">
        <label for="student-search" class="mb-1 block text-sm font-medium text-gray-700">Search Students</label>
        <input
            type="search"
            id="student-search"
            placeholder="Search students..."
            class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40 sm:max-w-sm"
        >
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">ID</th>
                    <th class="px-4 py-3 font-semibold">Name</th>
                    <th class="px-4 py-3 font-semibold">Email</th>
                    <th class="px-4 py-3 font-semibold">Phone</th>
                    <th class="px-4 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody id="student-table-body" class="divide-y divide-gray-200">
                {{-- Students will be loaded using Fetch API --}}
            </tbody>
        </table>
    </div>

    <div id="student-pagination" class="mt-4 flex items-center justify-between gap-3">
        <button type="button" id="student-previous" disabled
                class="inline-flex cursor-pointer items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-white">
            Previous
        </button>
        <span id="student-page" class="text-sm text-gray-600">Page 1</span>
        <button type="button" id="student-next"
                class="inline-flex cursor-pointer items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-white">
            Next
        </button>
    </div>

    <script>
        const studentDataUrl = @json(route('students.data'));
        const studentBaseUrl = @json(url('students'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        const studentSearch = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');

        const cellClass = 'whitespace-nowrap px-4 py-3';
        const messageCellClass = 'px-4 py-6 text-center text-gray-500';
        const errorCellClass = 'px-4 py-6 text-center text-red-600';
        const linkClass = 'font-medium text-blue-600 hover:text-blue-800';
        const deleteButtonClass = 'cursor-pointer rounded-md bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700';

        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout;

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (ch) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
            });
        }

        async function loadStudents(page = 1) {
            const params = new URLSearchParams({
                search: studentSearch.value.trim(),
                page: page,
            });

            if (studentController) {
                studentController.abort();
            }
            studentController = new AbortController();

            try {
                const response = await fetch(`${studentDataUrl}?${params}`, {
                    signal: studentController.signal,
                    headers: { 'Accept': 'application/json' },
                });

                if (!response.ok) {
                    throw new Error(`Server returned status ${response.status}`);
                }

                const data = await response.json();

                studentTableBody.innerHTML = renderStudents(data);

                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error(error);
                studentTableBody.innerHTML =
                    `<tr><td colspan="5" class="${errorCellClass}">Could not load students. Please try again.</td></tr>`;
            }
        }

        function renderStudents(data) {
            if (data.students.length === 0) {
                return `
                    <tr>
                        <td colspan="5" class="${messageCellClass}">No students found.</td>
                    </tr>
                `;
            }

            let studentTableRows = '';

            data.students.forEach(student => {
                studentTableRows += `
                    <tr class="hover:bg-gray-50">
                        <td class="${cellClass}">${escapeHtml(student.id)}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">${escapeHtml(student.name)}</td>
                        <td class="${cellClass}">${escapeHtml(student.email)}</td>
                        <td class="${cellClass}">${escapeHtml(student.phone)}</td>
                        <td class="${cellClass}">
                            <div class="flex items-center gap-3">
                                <a href="${studentBaseUrl}/${student.id}" class="${linkClass}">View</a>
                                <a href="${studentBaseUrl}/${student.id}/edit" class="${linkClass}">Edit</a>
                                <form action="${studentBaseUrl}/${student.id}" method="POST" class="inline"
                                      onsubmit="return confirm('Are you sure you want to delete this record?')">
                                    <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="${deleteButtonClass}">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                `;
            });

            return studentTableRows;
        }

        function updateStudentPagination(currentStudentPage, lastStudentPage) {
            const previousButton = document.querySelector('#student-previous');
            const nextButton = document.querySelector('#student-next');
            const pageLabel = document.querySelector('#student-page');

            previousButton.disabled = currentStudentPage === 1;
            nextButton.disabled = currentStudentPage === lastStudentPage;
            pageLabel.textContent = `Page ${currentStudentPage} of ${lastStudentPage}`;
        }

        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        document.querySelector('#student-next').addEventListener('click', function () {
            if (currentStudentPage < lastStudentPage) {
                loadStudents(currentStudentPage + 1);
            }
        });

        document.querySelector('#student-previous').addEventListener('click', function () {
            if (currentStudentPage > 1) {
                loadStudents(currentStudentPage - 1);
            }
        });

        studentSearch.addEventListener('input', function () {
            clearTimeout(studentSearchTimeout);
            studentSearchTimeout = setTimeout(function () {
                loadStudents(1);
            }, 300);
        });
    </script>
</x-layouts.app>