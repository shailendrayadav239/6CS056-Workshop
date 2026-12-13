<x-layouts.app title="Create Course">
    <div class="mx-auto w-full max-w-2xl rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h1 class="mb-6 text-2xl font-semibold text-gray-900">Create Course</h1>

        <form action="{{ route('courses.store') }}" method="POST">
            @csrf

            @include('course._form')

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <button type="submit"
                        class="inline-flex w-full cursor-pointer items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 sm:w-auto">
                    Create Course
                </button>
                <a href="{{ route('courses.index') }}"
                   class="inline-flex w-full items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 sm:w-auto">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</x-layouts.app>