<label>Weight (kg)<input name="weight" type="number" required min="1" max="1000" step=".01" value="{{ old('weight',$current?->weight) }}"></label>
<label>Height (cm) <small>optional</small><input name="height" type="number" min="20" max="300" step=".01" value="{{ old('height',$current?->height) }}"></label>
<label>Waist (cm) <small>optional</small><input name="waist" type="number" min="10" max="500" step=".01" value="{{ old('waist',$current?->waist) }}"></label>
<label>Progress notes <small>optional</small><input name="notes" maxlength="500" value="{{ old('notes',$current?->notes) }}"></label>
