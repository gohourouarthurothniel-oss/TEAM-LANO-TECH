@props(['name'])

@error($name)
    <p class="error-text" role="alert">
        <x-icon name="alert" class="size-3.5" />
        {{ $message }}
    </p>
@enderror
