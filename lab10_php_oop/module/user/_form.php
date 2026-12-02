<?php
function buatFormUser(array $values, array $errors, $submitLabel)
{
    $form = new Form("", $submitLabel);
    $form->addHidden("csrf_token", csrf_token());
    $form->addField("nama", "Nama Lengkap", "text", [], ["required" => true, "maxlength" => 100]);
    $form->addField("email", "Email", "email", [], ["required" => true, "maxlength" => 120]);
    $form->setValues($values);
    $form->setErrors($errors);
    return $form;
}

function prosesUser(Database $db, $id = null)
{
    $nama  = trim((string)($_POST["nama"] ?? ""));
    $email = trim((string)($_POST["email"] ?? ""));
    $err = [];
    if (!csrf_verify())                                  return ["nama" => "Token keamanan tidak valid."];
    if ($nama === "")                                    $err["nama"] = "Nama wajib diisi.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $err["email"] = "Email harus valid.";
    if ($err) return $err;
    try {
        if ($id === null) $db->insert("users", ["nama" => $nama, "email" => $email]);
        else              $db->update("users", ["nama" => $nama, "email" => $email], ["id" => (int)$id]);
    } catch (mysqli_sql_exception $ex) {
        if ((int)$ex->getCode() === 1062) return ["email" => "Email sudah terdaftar."];
        throw $ex;
    }
    return [];
}
?>
