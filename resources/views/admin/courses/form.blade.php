<div class="form">
    <div class="field">
        <label for="name">课程名称</label>
        <input class="input" id="name" name="name" type="text"
               value="{{ old('name', $course->name ?? '') }}" placeholder="如 数据库" required>
    </div>

    <div class="field">
        <label for="teacher_id">授课教师</label>
        <select class="input" id="teacher_id" name="teacher_id">
            <option value="">待安排</option>
            @foreach($teachers as $teacher)
                <option value="{{ $teacher->id }}"
                    @selected((string) old('teacher_id', $course->teacher_id ?? '') === (string) $teacher->id)>
                    {{ $teacher->name }}（{{ $teacher->username }}）
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="description">课程简介</label>
        <textarea class="input" id="description" name="description" rows="3"
                  placeholder="一句话说明这门课">{{ old('description', $course->description ?? '') }}</textarea>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">{{ $submitText }}</button>
        <a class="btn" href="{{ route('admin.courses.index') }}">取消</a>
    </div>
</div>
