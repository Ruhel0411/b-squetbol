<?php
	include_once __DIR__ .'/../config/conexion.php';
	//obtener la cantidad de usuarios
	function totalUsuarios(){
		global $conector;
		$stmt = $conector->prepare("SELECT *FROM usuarios");
		$stmt->execute();
		$stmt->store_result();
		
		$total = $stmt->num_rows;
		$stmt->close();
		if($total>0){
			return $total;
		}else{
			return 0;
		}
	}
	function totalusuariosEstado($est){
		global $conector;
		$stmt = $conector->prepare("SELECT *FROM usuarios WHERE estUsu=?");
		$stmt->bind_param("i",$est);
		$stmt->execute();
		$stmt->store_result();
		$total = $stmt->num_rows;
		$stmt->close();
		if($total>0){
			return $total;
		}else{
			return 0;
		}
	}
	function obtenerUsuarios(){
		global $conector;
		$sql = "SELECT * FROM usuarios ORDER BY regUsu DESC";
		$query = $conector->query($sql);
		if($query->num_rows > 0){
			return $query;
		}else{
			return null;
		}
	}
	function verificarDocumento($documento, $tipoDocumento, $id = null){
		global $conector;
		
		if(is_null($id)){
			$stmt = $conector->prepare("SELECT 1 FROM usuarios WHERE docUsu = ? AND tipDoc = ?");
			$stmt->bind_param("ss", $documento, $tipoDocumento);
		}else{
			$stmt = $conector->prepare("SELECT 1 FROM usuarios WHERE docUsu = ? AND tipDoc = ? AND codUsu <> ?");
			$stmt->bind_param("ssi", $documento, $tipoDocumento, $id);
		}
		
		$stmt->execute();
		$stmt->store_result();
		$existe = $stmt->num_rows > 0;
		$stmt->close();
		
		return $existe;
	}
	function verificarCorreo($cor,$id=null){
		global $conector;
		if(is_null($id)){
			$stmt = $conector->prepare("select 1 from usuarios where corUsu=?");
			$stmt->bind_param("s",$cor);
		}else{
			$stmt = $conector->prepare("select 1 from usuarios where corUsu=? and codUsu<>?");
			$stmt->bind_param("si",$cor,$id);
		}
		$stmt->execute();
		$stmt->store_result();
		$existe = $stmt->num_rows;
		$stmt->close();
		return $existe;
	}
	function verificarCelular($cel,$id=null){
		global $conector;
		if(is_null($id)){
			$stmt = $conector->prepare("select 1 from usuarios where telUsu=?");
			$stmt->bind_param("s",$cel);
		}else{
			$stmt = $conector->prepare("select 1 from usuarios where telUsu=? and codUsu<>?");
			$stmt->bind_param("si",$cel,$id);
		}
		$stmt->execute();
		$stmt->store_result();
		$existe = $stmt->num_rows;
		$stmt->close();
		return $existe;
	}
	function verificarNombre($nom,$id=null){
		global $conector;
		if(is_null($id)){
			$stmt = $conector->prepare("select 1 from usuarios where nomUsu=?");
			$stmt->bind_param("s",$nom);
		}else{
			$stmt = $conector->prepare("select 1 from usuarios where nomUsu=? and codUsu<>?");
			$stmt->bind_param("si",$nom,$id);
		}
		$stmt->execute();
		$stmt->store_result();
		$existe = $stmt->num_rows;
		$stmt->close();
		return $existe;
	}
	function verificarApellido($app,$id=null){
		global $conector;
		if(is_null($id)){
			$stmt = $conector->prepare("select 1 from usuarios where apeUsu=?");
			$stmt->bind_param("s",$app);
		}else{
			$stmt = $conector->prepare("select 1 from usuarios where apeUsu=? and codUsu<>?");
			$stmt->bind_param("si",$app,$id);
		}
		$stmt->execute();
		$stmt->store_result();
		$existe = $stmt->num_rows;
		$stmt->close();
		return $existe;
	}
	function insertarUsuarios($nom, $ape, $apm, $cor, $pas, $rol, $est, $reg, $tipDoc, $doc, $tel){
		global $conector;
		$stmt = $conector->prepare("INSERT INTO usuarios (nomUsu, apeUsu, apmUsu, corUsu, pasUsu, rolUsu, estUsu, regUsu, tipDoc, docUsu, telUsu) 
									VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
		if (!$stmt) {
			return ["success" => false, "message" => "Error en prepare: " . $conector->error];
		}

		$stmt->bind_param("sssssiisiss", $nom, $ape, $apm, $cor, $pas, $rol, $est, $reg, $tipDoc, $doc, $tel);

		if ($stmt->execute()) {
			$id = $conector->insert_id;
			$stmt->close();
			return ["success" => true, "id" => $id, "message" => "Usuario registrado correctamente."];
		} else {
			$error = $stmt->error;
			$stmt->close();
			return ["success" => false, "message" => "Error al insertar: " . $error];
		}
	}

?>