
<?php
session_start();

$books = [
    [
        "id" => 1,
        "title" => "Clean Code",
        "author" => "Robert Martin",
        "genre" => "Technology",
        "year" => 2008,
        "pages" => 464,
        "image_url" => "https://via.placeholder.com/60x80.png?text=Book"
    ],
    [
        "id" => 2,
        "title" => "Sapiens",
        "author" => "Yuval Harari",
        "genre" => "History",
        "year" => 2011,
        "pages" => 498,
        "image_url" => "https://via.placeholder.com/60x80.png?text=Book"
    ],
    [
        "id" => 3,
        "title" => "The Pragmatic Programmer",
        "author" => "Andrew Hunt",
        "genre" => "Technology",
        "year" => 1999,
        "pages" => 352,
        "image_url" => "https://via.placeholder.com/60x80.png?text=Book"
    ]
];

if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = $books;
}

$books = $_SESSION['books'];


$genres = [
    "Fiction",
    "Non-Fiction",
    "Science",
    "History",
    "Biography",
    "Technology"
];


$errors = [];
$submittedData = [
    'title' => '',
    'author' => '',
    'genre' => '',
    'year' => '',
    'pages' => '',
    'image_url' => ''
];

$isEditMode = false;
$editId = null;

if (isset($_GET['edit_id'])) {
    $editId = (int) $_GET['edit_id'];

    foreach ($books as $book) {
        if ($book['id'] === $editId) {
            $submittedData = $book;
            $isEditMode = true;
            break;
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int) $_POST['delete_id'];

    $books = array_filter($books, function ($book) use ($deleteId) {
        return $book['id'] !== $deleteId;
    });

    $books = array_values($books);

    $_SESSION['books'] = $books;
    $_SESSION['success'] = 'Book deleted successfully.';

    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {

    $submittedData['title'] = htmlspecialchars(trim($_POST['title'] ?? ''));
    $submittedData['author'] = htmlspecialchars(trim($_POST['author'] ?? ''));
    $submittedData['genre'] = htmlspecialchars(trim($_POST['genre'] ?? ''));
    $submittedData['year'] = htmlspecialchars(trim($_POST['year'] ?? ''));
    $submittedData['pages'] = htmlspecialchars(trim($_POST['pages'] ?? ''));
    $submittedData['image_url'] = htmlspecialchars(trim($_POST['image_url'] ?? ''));

    if (empty($submittedData['title'])) {
        $errors['title'] = 'Title is required.';
    } elseif (strlen($submittedData['title']) < 3 || strlen($submittedData['title']) > 120) {
        $errors['title'] = 'Title must be between 3 and 120 characters.';
    }

    if (empty($submittedData['author'])) {
        $errors['author'] = 'Author is required.';
    } else {
        $authorWords = array_filter(explode(' ', $submittedData['author']));

        if (count($authorWords) < 2) {
            $errors['author'] = 'Author must contain at least first and last name.';
        }
    }

    if (empty($submittedData['genre'])) {
        $errors['genre'] = 'Genre is required.';
    } elseif (!in_array($submittedData['genre'], $genres)) {
        $errors['genre'] = 'Invalid genre selected.';
    }

    $currentYear = date('Y');

    if (empty($submittedData['year'])) {
        $errors['year'] = 'Year is required.';
    } elseif (!filter_var($submittedData['year'], FILTER_VALIDATE_INT)) {
        $errors['year'] = 'Year must be a valid integer.';
    } elseif (
        strlen($submittedData['year']) !== 4 ||
        $submittedData['year'] < 1000 ||
        $submittedData['year'] > $currentYear
    ) {
        $errors['year'] = 'Year must be between 1000 and current year.';
    }

    if (empty($submittedData['pages'])) {
        $errors['pages'] = 'Pages are required.';
    } elseif (!filter_var($submittedData['pages'], FILTER_VALIDATE_INT)) {
        $errors['pages'] = 'Pages must be a valid integer.';
    } elseif ($submittedData['pages'] <= 0) {
        $errors['pages'] = 'Pages must be greater than 0.';
    }

    if (!empty($submittedData['image_url'])) {
        if (!preg_match('/\.(jpg|jpeg|png|gif)$/i', $submittedData['image_url'])) {
            $errors['image_url'] = 'Image URL must end with .jpg, .jpeg, .png, or .gif';
        }
    }

    if (empty($errors)) {

        if (isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
            $updateId = (int) $_POST['edit_id'];

            foreach ($books as &$book) {
                if ($book['id'] === $updateId) {
                    $book['title'] = $submittedData['title'];
                    $book['author'] = $submittedData['author'];
                    $book['genre'] = $submittedData['genre'];
                    $book['year'] = (int) $submittedData['year'];
                    $book['pages'] = (int) $submittedData['pages'];
                    $book['image_url'] = $submittedData['image_url'];
                }
            }

            unset($book);

            $_SESSION['success'] = 'Book updated successfully.';

        } else {

            $maxId = 0;

            foreach ($books as $book) {
                if ($book['id'] > $maxId) {
                    $maxId = $book['id'];
                }
            }

            $newBook = [
                'id' => $maxId + 1,
                'title' => $submittedData['title'],
                'author' => $submittedData['author'],
                'genre' => $submittedData['genre'],
                'year' => (int) $submittedData['year'],
                'pages' => (int) $submittedData['pages'],
                'image_url' => $submittedData['image_url']
            ];

            $books[] = $newBook;

            $_SESSION['success'] = 'Book added successfully.';
        }

        $_SESSION['books'] = $books;

        $submittedData = [
            'title' => '',
            'author' => '',
            'genre' => '',
            'year' => '',
            'pages' => '',
            'image_url' => ''
        ];

        header('Location: index.php');
        exit;
    }
}

$search = htmlspecialchars(trim($_GET['search'] ?? ''));

if (!empty($search)) {
    $filteredBooks = [];

    foreach ($books as $book) {
        if (
            stripos($book['title'], $search) !== false ||
            stripos($book['author'], $search) !== false
        ) {
            $filteredBooks[] = $book;
        }
    }

    $books = $filteredBooks;
}

$allowedSortColumns = ['title', 'author', 'genre', 'year', 'pages'];

$sort = $_GET['sort'] ?? '';
$order = $_GET['order'] ?? 'asc';

if (in_array($sort, $allowedSortColumns)) {

    usort($books, function ($a, $b) use ($sort, $order) {

        if ($a[$sort] == $b[$sort]) {
            return 0;
        }

        if ($order === 'desc') {
            return ($a[$sort] < $b[$sort]) ? 1 : -1;
        }

        return ($a[$sort] > $b[$sort]) ? 1 : -1;
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Book Library</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="mb-4 text-center">
        <h1 class="fw-bold">Personal Book Library</h1>
        <p class="text-muted">Manage your books with PHP & Bootstrap 5</p>
    </div>

    <div class="row g-4">

        <div class="col-lg-4">

            <div class="card shadow-sm">
                <div class="card-body">

                    <h3 class="card-title mb-4">
                        <?php echo $isEditMode ? 'Edit Book' : 'Add New Book'; ?>
                    </h3>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php
                                echo htmlspecialchars($_SESSION['success']);
                                unset($_SESSION['success']);
                            ?>

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                            ></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            Please fix the errors below.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">

                        <?php if ($isEditMode): ?>
                            <input
                                type="hidden"
                                name="edit_id"
                                value="<?php echo htmlspecialchars($editId); ?>"
                            >
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Title</label>

                            <input
                                type="text"
                                name="title"
                                class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>"
                                value="<?php echo htmlspecialchars($submittedData['title']); ?>"
                            >

                            <?php if (isset($errors['title'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errors['title']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Author</label>

                            <input
                                type="text"
                                name="author"
                                class="form-control <?php echo isset($errors['author']) ? 'is-invalid' : ''; ?>"
                                value="<?php echo htmlspecialchars($submittedData['author']); ?>"
                            >

                            <?php if (isset($errors['author'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errors['author']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Genre</label>

                            <select
                                name="genre"
                                class="form-select <?php echo isset($errors['genre']) ? 'is-invalid' : ''; ?>"
                            >
                                <option value="">Select Genre</option>

                                <?php foreach ($genres as $genre): ?>
                                    <option
                                        value="<?php echo htmlspecialchars($genre); ?>"
                                        <?php echo ($submittedData['genre'] === $genre) ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($genre); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if (isset($errors['genre'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errors['genre']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Year</label>

                            <input
                                type="number"
                                name="year"
                                class="form-control <?php echo isset($errors['year']) ? 'is-invalid' : ''; ?>"
                                value="<?php echo htmlspecialchars($submittedData['year']); ?>"
                            >

                            <?php if (isset($errors['year'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errors['year']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Pages</label>

                            <input
                                type="number"
                                name="pages"
                                class="form-control <?php echo isset($errors['pages']) ? 'is-invalid' : ''; ?>"
                                value="<?php echo htmlspecialchars($submittedData['pages']); ?>"
                            >

                            <?php if (isset($errors['pages'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errors['pages']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Cover Image URL</label>

                            <input
                                type="text"
                                name="image_url"
                                class="form-control <?php echo isset($errors['image_url']) ? 'is-invalid' : ''; ?>"
                                value="<?php echo htmlspecialchars($submittedData['image_url']); ?>"
                            >

                            <?php if (isset($errors['image_url'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errors['image_url']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <?php echo $isEditMode ? 'Update Book' : 'Add Book'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">

            <div class="card shadow-sm">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h3 class="mb-0">Book Collection</h3>

                        <form method="GET" class="d-flex">
                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search title or author"
                                value="<?php echo htmlspecialchars($search); ?>"
                            >

                            <button class="btn btn-dark ms-2">
                                Search
                            </button>
                        </form>
                    </div>

                    <div class="table-responsive">

                        <table class="table table-striped table-hover table-bordered align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Cover</th>

                                    <th>
                                        <a
                                            href="?sort=title&order=<?php echo ($order === 'asc') ? 'desc' : 'asc'; ?>"
                                            class="text-white text-decoration-none"
                                        >
                                            Title
                                        </a>
                                    </th>

                                    <th>
                                        <a
                                            href="?sort=author&order=<?php echo ($order === 'asc') ? 'desc' : 'asc'; ?>"
                                            class="text-white text-decoration-none"
                                        >
                                            Author
                                        </a>
                                    </th>

                                    <th>
                                        <a
                                            href="?sort=genre&order=<?php echo ($order === 'asc') ? 'desc' : 'asc'; ?>"
                                            class="text-white text-decoration-none"
                                        >
                                            Genre
                                        </a>
                                    </th>

                                    <th>
                                        <a
                                            href="?sort=year&order=<?php echo ($order === 'asc') ? 'desc' : 'asc'; ?>"
                                            class="text-white text-decoration-none"
                                        >
                                            Year
                                        </a>
                                    </th>

                                    <th>
                                        <a
                                            href="?sort=pages&order=<?php echo ($order === 'asc') ? 'desc' : 'asc'; ?>"
                                            class="text-white text-decoration-none"
                                        >
                                            Pages
                                        </a>
                                    </th>

                                    <th width="160">Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($books)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">
                                            No books found.
                                        </td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($books as $book): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($book['id']); ?></td>

                                        <td>
                                            <?php if (!empty($book['image_url'])): ?>
                                                <img
                                                    src="<?php echo htmlspecialchars($book['image_url']); ?>"
                                                    alt="Book Cover"
                                                    width="60"
                                                    class="img-thumbnail"
                                                >
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>

                                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                                        <td><?php echo htmlspecialchars($book['genre']); ?></td>
                                        <td><?php echo htmlspecialchars($book['year']); ?></td>
                                        <td><?php echo htmlspecialchars($book['pages']); ?></td>

                                        <td>
                                            <a
                                                href="?edit_id=<?php echo htmlspecialchars($book['id']); ?>"
                                                class="btn btn-warning btn-sm"
                                            >
                                                Edit
                                            </a>

                                            <button
                                                type="button"
                                                class="btn btn-danger btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal<?php echo $book['id']; ?>"
                                            >
                                                Delete
                                            </button>

                                            <div
                                                class="modal fade"
                                                id="deleteModal<?php echo $book['id']; ?>"
                                                tabindex="-1"
                                            >
                                                <div class="modal-dialog">
                                                    <div class="modal-content">

                                                        <div class="modal-header">
                                                            <h5 class="modal-title">
                                                                Confirm Delete
                                                            </h5>

                                                            <button
                                                                type="button"
                                                                class="btn-close"
                                                                data-bs-dismiss="modal"
                                                            ></button>
                                                        </div>

                                                        <div class="modal-body">
                                                            Are you sure you want to delete this book?
                                                        </div>

                                                        <div class="modal-footer">

                                                            <button
                                                                type="button"
                                                                class="btn btn-secondary"
                                                                data-bs-dismiss="modal"
                                                            >
                                                                Cancel
                                                            </button>

                                                            <form method="POST">
                                                                <input
                                                                    type="hidden"
                                                                    name="delete_id"
                                                                    value="<?php echo htmlspecialchars($book['id']); ?>"
                                                                >

                                                                <button
                                                                    type="submit"
                                                                    class="btn btn-danger"
                                                                >
                                                                    Delete
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
