<x-layouts.app title="Student Details">
    <h1 class="mb-6 text-2xl font-semibold text-gray-900">Student Details</h1>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <dl class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500">ID</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $student->id }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Name</dt>
                <dd class="mt-1 text-lg font-semibold text-gray-900">{{ $student->name }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Email</dt>
                <dd class="mt-1 break-words font-medium text-gray-900">{{ $student->email }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Phone</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $student->phone }}</dd>
            </div>
            <div class="md:col-span-2">
                <dt class="text-sm text-gray-500">Address</dt>
                <dd class="mt-1 text-gray-900">{{ $student->address ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Date of Birth</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $student->date_of_birth?->format('d M Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Age</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $student->age ?? 'Not available' }}</dd>
            </div>
        </dl>
    </div>

    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
        <a href="{{ route('students.edit', $student) }}"
           class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
            Edit Student
        </a>
        <a href="{{ route('students.index') }}"
           class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Back to Students
        </a>
    </div>
</x-layouts.app>