<x-guest-layout>
    <form method="POST" action="{{ route('register') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @csrf

        <div class="col-span-1">
            <label class="text-sm font-medium">Prénom</label>
            <input id="first_name" name="first_name" value="{{ old('first_name') }}" type="text" placeholder="Prénom" class="w-full h-12 rounded-lg border border-[#cfd7e7] dark:border-gray-600 bg-[#f8f9fc] dark:bg-gray-800 px-4 focus:outline-none" />
            @error('first_name')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="col-span-1">
            <label class="text-sm font-medium">Nom</label>
            <input id="last_name" name="last_name" value="{{ old('last_name') }}" type="text" placeholder="Nom" class="w-full h-12 rounded-lg border border-[#cfd7e7] dark:border-gray-600 bg-[#f8f9fc] dark:bg-gray-800 px-4 focus:outline-none" />
            @error('last_name')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="col-span-1 md:col-span-2">
            <label class="text-sm font-medium">Adresse e‑mail</label>
            <input id="email" name="email" value="{{ old('email') }}" type="email" placeholder="votre@exemple.com" class="w-full h-12 rounded-lg border border-[#cfd7e7] dark:border-gray-600 bg-[#f8f9fc] dark:bg-gray-800 px-4 focus:outline-none" required />
            @error('email')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="text-sm font-medium">Mot de passe</label>
            <input id="password" name="password" type="password" placeholder="••••••••" class="w-full h-12 rounded-lg border border-[#cfd7e7] dark:border-gray-600 bg-[#f8f9fc] dark:bg-gray-800 px-4 focus:outline-none" required autocomplete="new-password" />
            @error('password')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="text-sm font-medium">Confirmer mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" placeholder="••••••••" class="w-full h-12 rounded-lg border border-[#cfd7e7] dark:border-gray-600 bg-[#f8f9fc] dark:bg-gray-800 px-4 focus:outline-none" required />
        </div>

        <div class="md:col-span-2 flex items-center gap-3 mt-2">
            <input type="checkbox" id="agree" class="w-4 h-4" />
            <label for="agree" class="text-sm text-[#4c669a]">J'accepte les <a href="#" class="text-primary">conditions d'utilisation</a></label>
        </div>

        <div class="md:col-span-2">
            <button type="submit" class="w-full h-12 rounded-lg bg-primary text-white font-bold">Créer mon compte</button>
        </div>

        <div class="md:col-span-2 text-center text-sm text-[#4c669a]">
            Déjà inscrit ? <a href="{{ route('login') }}" class="text-primary font-medium">Se connecter</a>
        </div>
    </form>
</x-guest-layout>
