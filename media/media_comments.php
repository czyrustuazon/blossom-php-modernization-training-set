<?PHP
require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
//session_regenerate_id(true);
db_connect('media');

// This makes it imposible for the user to stop the upload process while it's happening
ignore_user_abort(true); 

if(!empty($_SESSION['user_id']))
{

	$user_id 			= $_SESSION['user_id'];

	delete_post_comment ($user_id);
	edit_post_comment ($user_id);
	execute_edit_comment($user_id);

	// has to go after the part that contains this tag
	echo @$_GET['message'];
	
	// get['pic'] is what's loaded when the page is first visited
	// get['pic'] is used after the user edits comments
	$image_name			= !empty($_GET['pic']) ? max_length($_GET['pic'], 51) : @max_length($_GET['image'], 51);
	
	$picture_location = @getimagesize(ROOT.ADJUSTED_PIC_LOCATION.$image_name . '.jpg');
	
	if ($picture_location != 0)
	{
		echo "<img src='".ROOT. ADJUSTED_PIC_LOCATION.$image_name . ".jpg'". " border='0'/>";

		// Then output all the comments made under the posts, along with the option to edit or delete the comments
		$execution = db_query("Select id, 
		comment_content, 
		date_created, 
		date_edited, 
		user_id, 
		replying_to_comment, 
		post_id_origin, 
		ip_address 
		FROM media_comment 
		WHERE post_id_origin='{$image_name}' and user_id='{$user_id}' Order BY date_created DESC");
			
		echo "<div>";
		while ($results = mysql_fetch_assoc($execution))
		{
			$comment_id =$results['id'];
		
			echo "<br/>Comment: ", db_output($results['comment_content'])."<br/>";
			echo "Date: ", db_output($results['date_created'])."<br/>";
			echo "UserID: ",db_output($results['user_id'])."<br/>";
			echo "Replying to: ",db_output($results['replying_to_comment'])."<br/>";
			echo "Post Origin: ",db_output($results['post_id_origin'])."<br/>";
			echo "IP ADRES: ",db_output($results['ip_address'])."<br/>";
			echo "Edited: ",db_output($results['date_edited'])."<br/>";
						
			echo "<a href='?edit_comment={$comment_id}&image={$image_name}'>Edit</a> ";
			echo "<a href='?del_comment={$comment_id}&image={$image_name}'>Delete</a><br/>";
						
		}
		echo "</div>";
			
		unset($view_comments, $execute, $execution, $results, $comment_id);	
	}
	else
	{
		redirect_to('media_updel.php');
	}
	db_close();	
	
}
else
{
	redirect_to('login.php');
}


function edit_post_comment ($user_id)
{
	if (!empty($_GET['edit_comment']))
	{
		// This particular get value cannot contain any zeros or else, all parent comments will be deleted
		$comment_to_be_edited = numbers_and_letters_only($_GET['edit_comment']);
		$image_name = max_length($_GET['image'], 51);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from media_comment where user_id='{$user_id}' and id='{$comment_to_be_edited}'");

		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Select the comment the user chose to edit and plug in those values into the form
			$execution = db_query("Select comment_content from media_comment 
											where user_id='{$user_id}' and id='{$comment_to_be_edited}'");
											
			$results = mysql_fetch_assoc($execution);
		
		?>
				<form method="post" action="media_comments.php?pic=<?PHP echo $image_name;?>">
				  <label>
				  <textarea name="revised_comment" id="textarea" cols="45" rows="5"><?PHP echo $results['comment_content']; ?></textarea>
				  </label>
				  <label> 
				  <input type="hidden" name="comment_id" id="hiddenField2" value="<?PHP echo $comment_to_be_edited; ?>"/>
				  <br />
				  Leave edit by stamp 
				  <input type="checkbox" name="apply_trace_of_edit" id="checkbox" value="1" checked/>
				  <br />
				  <input type="submit" name="alter_comment" id="button" value="Submit" />
				  </label>
				</form>
	
	<?PHP
		die();
		}
	
		else
		{
			$_GET['message'] = 'An error has occured. Comment cannot be found';
		}
		unset($comment_to_be_edited, $execute, $execution, $results);
	}

}

function delete_post_comment ($user_id)
{
	if (!empty($_GET['del_comment']))
	{
		// This particular get value cannot contain any zeros or else, all parent comments will be deleted
		$comment_to_be_deleted = numbers_and_letters_only($_GET['del_comment']);
		$image_name = max_length($_GET['image'], 51);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from media_comment where user_id='{$user_id}' and id='{$comment_to_be_deleted}'");
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
		
			//Find the mother_comment first, to avoid deleting comments from other unrelated posts
			$execution = db_query("Select is_mother, replying_to_comment 
											from media_comment where user_id='{$user_id}' and id='{$comment_to_be_deleted}'");
			
			$results = mysql_fetch_assoc ($execution);
			
			// Only delete the comment the user selected
			db_query("Delete from media_comment 
							where user_id = '{$user_id}' and id='{$comment_to_be_deleted}' LIMIT 1");
			
			/* If the is_mother value is zero and replying_to_comment is zero as well
				then that means, the comment is replying to the actual post itself.
				Making it a ROOT COMMENT
				
				Delete any comments that might've been made under it
				
				Comment root mother determine which post the comment was made in
			*/
			// It's not a mother and it's not replying to any comments, then delete all comments
			// under the comment
			// delete everything
			if ($results['is_mother'] == 0 && $results['replying_to_comment'] == 0)
			{
				db_query("Delete from media_comment 
								where user_id = '{$user_id}' and comment_root_mother='{$comment_to_be_deleted}' ");								
			}
			
			/* If the [is_mother] value is one and [replying_to_comment] is zero 
				then that means, it's a comment replying to another comment and it's the first one made
				
				Delete only the comments made under this one particular comment
				
				post
					-comment
						- reply to comment 1		X Selected for deletion
							- reply to comment 2	X Gets deleted
							- reply to comment 2	X Gets deleted
						- reply to comment 1
							- reply to comment 6	
							- reply to comment 6	
							- reply to comment 6	
							- reply to comment 6	
						- reply to comment 
					-comment
					-comment
					-comment
					
					
			// use comment id to get id of original owner of picture
	
			// if new comment, then (submit button)
				//generate a random id
				// sanitize
				// then post
				// ['is_mother'] = 1 ['replying_to_comment'] = 0 ['comment_root_mother'] = 0
			
		
			// else if it a comment replying to an existing comment (reply button)
				// Get the orignal comment's id
				// sanitize it
				// Check if the item really does exists
					// generate a random id
				
					// replying_to_comment gets original_comment's id as value
				
					// determining comment_root_mother 
						// check if the comment_id's root mother is zero (SQL query)
						// if yes then assign comment_root_mother to equal comment_id, and is_mother = 1
						// if it contains a value, then assign that value into this comment and is_mother = 0
				
					// sanitize post
					// then post
			*/
			// only delete the branch
			else if($results['is_mother'] == 1 && $results['replying_to_comment'] != 0)
			{
				db_query("Delete from media_comment 
								where user_id = '{$user_id}' and replying_to_comment={$results['replying_to_comment']} ");		
			}
			redirect_to ('../message.php?code=a03');
			
			
		}
			
		else
		{
			$_GET['message'] = 'An error has occured. Comment was not deleted.';
			// meaning the comment did not existed
		}
		unset($comment_to_be_deleted, $execute, $execution, $results);
	}

}
function execute_edit_comment($user_id)
{

	if (!empty($_POST['alter_comment']))
	{
		$comment_to_be_altered = numbers_and_letters_only($_POST['comment_id']);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from media_comment where user_id='{$user_id}' and id='{$comment_to_be_altered}'");
		
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Sanitize the revised text for the comment field
			$revised_comment = max_length($_POST['revised_comment'], MAX_LENGTH_COMMENT);
			// initiate the update_text value
			$update_text = "";
			// This allows the user to let people know they alter the comment
			$apply_trace_of_edit = numbers_only($_POST['apply_trace_of_edit']);
			
			// Gets the current date
			$current_date = DEFAULT_TIME. TIME_ZONE_PREFIX;
			
			// If the user chooses to let people know they editted their comment, do so
			if ($apply_trace_of_edit == 1)
			{
				$update_text = "<br/>Comment edited on: ". $current_date ;
			}
			else
			{
				$update_text ="";
			}
			
			// Update the comment entry
			db_query("Update media_comment set 
							comment_content 		= '{$revised_comment}',
							date_edited				= '{$update_text}'
							
							where user_id='{$user_id}' AND id='{$comment_to_be_altered}'");
							
			$_GET['message'] = 'comment was edited successfully';
		}
		else
		{
			$_GET['message'] = 'An Error has occured. The comment does not exists';
		}
		unset($comment_id, $revised_comment, $update_text, $apply_trace_of_edit, $current_date);
	}
	
}
?>
