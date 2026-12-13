@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto bg-white shadow-lg rounded-lg p-6">
    <h2 class="text-2xl font-bold mb-4">Create New User</h2>

    @if ($errors->any())
        <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('users.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-gray-700">Name</label>
            <input type="text" name="name" value="{{ old('name') }}" class="w-full px-4 py-2 border rounded-lg focus:ring focus:ring-blue-300" required>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" class="w-full px-4 py-2 border rounded-lg focus:ring focus:ring-blue-300" required>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Password</label>
            <input type="password" name="password" class="w-full px-4 py-2 border rounded-lg focus:ring focus:ring-blue-300" required>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Roles</label>
            <select name="roles[]" id="rolesSelect" class="w-full px-4 py-2 border rounded-lg focus:ring focus:ring-blue-300" multiple required>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" data-role-name="{{ $role->name }}"
                        {{ in_array($role->id, (array) old('roles', [])) ? 'selected' : '' }}>
                        {{ $role->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div id="gstNumberWrapper" style="display: none;">
            <label class="block text-sm font-medium text-gray-700">GST Number <span class="text-xs text-gray-500">(Bank Branch)</span></label>
            <input type="text" name="gst_number" id="gstNumberInput" value="{{ old('gst_number') }}"
                   placeholder="e.g. 19AABCS1429B1ZB"
                   class="w-full px-4 py-2 border rounded-lg uppercase focus:ring focus:ring-blue-300">
        </div>

        <div class="flex items-center">
            <input type="checkbox" name="can_login" value="1" class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring focus:ring-blue-300" {{ old('can_login') ? 'checked' : '' }}>
            <label class="ml-2 text-sm text-gray-700">Allow Login</label>
        </div>

        <div class="flex space-x-4">
            <button type="submit" class="bg-green-500 hover:bg-green-600  px-4 py-2 rounded-lg">Create User</button>
            <a href="{{ route('users.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg">Cancel</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rolesSelect = document.getElementById('rolesSelect');
    const gstWrapper = document.getElementById('gstNumberWrapper');
    const gstInput = document.getElementById('gstNumberInput');

    function toggleGstField() {
        const hasBankBranch = Array.from(rolesSelect.selectedOptions).some(
            opt => opt.getAttribute('data-role-name') === 'Bank Branch'
        );
        gstWrapper.style.display = hasBankBranch ? '' : 'none';
        if (!hasBankBranch) {
            gstInput.disabled = true;
        } else {
            gstInput.disabled = false;
        }
    }

    rolesSelect.addEventListener('change', toggleGstField);
    toggleGstField();
});
</script>
@endsection
